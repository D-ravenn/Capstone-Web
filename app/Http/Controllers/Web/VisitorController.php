<?php

namespace App\Http\Controllers\Web;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\Visitor\CheckOutVisitorRequest;
use App\Http\Requests\Visitor\StoreVisitorRequest;
use App\Models\Visitor;
use App\Models\VisitorScanLog;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\VisitorSignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitorController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLog,
        private readonly VisitorSignatureService $signatures,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $visitors = Visitor::query()
            ->with('registrar')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q
                    ->where('visitor_name', 'like', "%{$search}%")
                    ->orWhere('vehicle_info', 'like', "%{$search}%")
                    ->orWhere('qr_code', 'like', "%{$search}%"));
            })
            ->when($request->filled('date'),
                fn ($query) => $query->whereDate('visit_date', $request->string('date')))
            ->when($request->string('status')->toString() === 'checked_in',
                fn ($query) => $query->whereNull('time_out'))
            ->when($request->string('status')->toString() === 'checked_out',
                fn ($query) => $query->whereNotNull('time_out'))
            ->latest('visit_date')
            ->latest('time_in')
            ->latest('id')
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        return view('web.visitors.index', [
            'visitors' => $visitors,
            'filters' => $request->only(['search', 'date', 'status']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.visitors.create');
    }

    public function store(StoreVisitorRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validated();
        $signaturePath = $this->signatures->storeFromDataUrl($validated['signature']);
        unset($validated['signature']);

        $expiryHours = (int) config('riamel.qr_expiry_hours', 24);

        $visitor = Visitor::create([
            ...$validated,
            'signature_path' => $signaturePath,
            'qr_code' => Visitor::nextQrCode(),
            'qr_expires_at' => now()->addHours($expiryHours),
            'qr_active' => true,
            'registered_by' => $request->user()->id,
        ]);

        $this->notificationService->notifyVisitorCheckIn($visitor);
        $this->auditLog->log(AuditAction::Create, $request->user(), $visitor, [
            'module' => 'visitor',
        ], $request);

        return redirect()->route('web.visitors.show', $visitor)
            ->with('success', 'Visitor logged successfully.');
    }

    public function show(Request $request, Visitor $visitor): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $visitor->load(['registrar', 'scanLogs.scanner']);

        return view('web.visitors.show', [
            'visitor' => $visitor,
        ]);
    }

    public function signature(Request $request, Visitor $visitor): StreamedResponse|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! is_string($visitor->signature_path) || $visitor->signature_path === '') {
            abort(404);
        }

        if (! Storage::disk(VisitorSignatureService::DISK)->exists($visitor->signature_path)) {
            abort(404);
        }

        return Storage::disk(VisitorSignatureService::DISK)->response(
            $visitor->signature_path,
            'visitor-signature.png',
            ['Content-Disposition' => 'inline; filename="visitor-signature.png"']
        );
    }

    public function checkOut(CheckOutVisitorRequest $request, Visitor $visitor): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $visitor->isCheckedIn()) {
            return back()->with('error', 'Visitor is already checked out.');
        }

        $visitor->update([
            'time_out' => $request->input('time_out', now()->format('H:i')),
        ]);

        $this->notificationService->resolveVisitorOverstayAlerts($visitor->id);

        $this->auditLog->log(AuditAction::Update, $request->user(), $visitor, [
            'action' => 'check_out',
        ], $request);

        return back()->with('success', 'Visitor checked out.');
    }

    public function deactivateQr(Request $request, Visitor $visitor): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $visitor->qr_active) {
            return back()->with('error', 'QR access is already deactivated.');
        }

        $visitor->update(['qr_active' => false]);

        $this->auditLog->log(AuditAction::QrDeactivate, $request->user(), $visitor, [], $request);

        return back()->with('success', 'Visitor QR access deactivated.');
    }

    public function scanForm(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.visitors.scan');
    }

    public function scan(Request $request): RedirectResponse|View
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'in:lookup,check_out'],
        ]);

        $visitor = Visitor::query()
            ->with('registrar')
            ->where('qr_code', $validated['qr_code'])
            ->first();

        if ($visitor === null) {
            return back()->withInput()->with('error', 'QR code not found.');
        }

        $action = $validated['action'] ?? 'lookup';

        // Lookup is record lookup: works for checked-in, checked-out, expired, or deactivated QR.
        if ($action === 'lookup') {
            $this->logScan($visitor, $action, $request);

            if (! $visitor->isCheckedIn()) {
                $note = 'Visitor found (already checked out).';
                if (! $visitor->isQrValid()) {
                    $reason = ! $visitor->qr_active ? 'deactivated' : 'expired';
                    $note = "Visitor found (already checked out). QR is {$reason}.";
                }

                return redirect()->route('web.visitors.show', $visitor)->with('success', $note);
            }

            if (! $visitor->isQrValid()) {
                $reason = ! $visitor->qr_active ? 'deactivated' : 'expired';

                return redirect()->route('web.visitors.show', $visitor)
                    ->with('success', "Visitor found. Note: QR is {$reason}.");
            }

            return redirect()->route('web.visitors.show', $visitor)
                ->with('success', 'Visitor QR validated.');
        }

        // Check-out still requires an active, non-expired QR.
        if (! $visitor->isQrValid()) {
            $reason = ! $visitor->qr_active ? 'deactivated' : 'expired';

            return back()->withInput()->with('error', "This QR code is {$reason} and cannot be used for check-out.");
        }

        $this->logScan($visitor, $action, $request);

        if (! $visitor->isCheckedIn()) {
            return redirect()->route('web.visitors.show', $visitor)
                ->with('error', 'Visitor is already checked out.');
        }

        $visitor->update(['time_out' => now()->format('H:i')]);

        return redirect()->route('web.visitors.show', $visitor)
            ->with('success', 'Visitor checked out via QR.');
    }

    private function logScan(Visitor $visitor, string $action, Request $request): void
    {
        VisitorScanLog::create([
            'visitor_id' => $visitor->id,
            'scanned_by' => $request->user()?->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        $this->auditLog->log(AuditAction::QrScan, $request->user(), $visitor, [
            'scan_action' => $action,
        ], $request);
    }
}
