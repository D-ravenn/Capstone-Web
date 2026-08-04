<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\CheckOutVisitorRequest;
use App\Http\Requests\Visitor\StoreVisitorRequest;
use App\Http\Resources\VisitorResource;
use App\Models\Visitor;
use App\Services\NotificationService;
use App\Services\VisitorSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VisitorController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}
    public function index(Request $request): AnonymousResourceCollection
    {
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
            ->paginate($this->perPage($request, 15));

        return VisitorResource::collection($visitors);
    }

    public function store(StoreVisitorRequest $request, VisitorSignatureService $signatures): JsonResponse
    {
        $validated = $request->validated();
        $signaturePath = $signatures->storeFromDataUrl($validated['signature']);
        unset($validated['signature']);

        $visitor = Visitor::create([
            ...$validated,
            'signature_path' => $signaturePath,
            'qr_code' => Visitor::nextQrCode(),
            'registered_by' => $request->user()->id,
        ]);

        app(\App\Services\NotificationService::class)->notifyVisitorCheckIn($visitor);

        return response()->json([
            'message' => 'Visitor registered.',
            'visitor' => new VisitorResource($visitor->load('registrar')),
        ], 201);
    }

    public function show(Visitor $visitor): JsonResponse
    {
        return response()->json([
            'visitor' => new VisitorResource($visitor->load('registrar')),
        ]);
    }

    public function checkOut(CheckOutVisitorRequest $request, Visitor $visitor): JsonResponse
    {
        if (! $visitor->isCheckedIn()) {
            return response()->json(['message' => 'Visitor is already checked out.'], 422);
        }

        $visitor->update([
            'time_out' => $request->input('time_out', now()->format('H:i')),
        ]);

        $this->notificationService->resolveVisitorOverstayAlerts($visitor->id);

        return response()->json([
            'message' => 'Visitor checked out.',
            'visitor' => new VisitorResource($visitor->fresh('registrar')),
        ]);
    }

    /**
     * Scan / validate a visitor QR code for farm access traceability.
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'in:lookup,check_out'],
        ]);

        $visitor = Visitor::query()
            ->with('registrar')
            ->where('qr_code', $validated['qr_code'])
            ->first();

        if ($visitor === null) {
            return response()->json(['message' => 'QR code not found.'], 404);
        }

        $action = $validated['action'] ?? 'lookup';

        if ($action === 'lookup') {
            return response()->json([
                'message' => $visitor->isCheckedIn()
                    ? ($visitor->isQrValid() ? 'Visitor QR validated.' : 'Visitor found (QR inactive or expired).')
                    : 'Visitor found (already checked out).',
                'visitor' => new VisitorResource($visitor->load('registrar')),
            ]);
        }

        if (! $visitor->isQrValid()) {
            $reason = ! $visitor->qr_active ? 'deactivated' : 'expired';

            return response()->json([
                'message' => "This QR code is {$reason} and cannot be used for check-out.",
                'visitor' => new VisitorResource($visitor),
            ], 422);
        }

        if (! $visitor->isCheckedIn()) {
            return response()->json([
                'message' => 'Visitor is already checked out.',
                'visitor' => new VisitorResource($visitor),
            ], 422);
        }

        $visitor->update(['time_out' => now()->format('H:i')]);
        $visitor->refresh();

        $this->notificationService->resolveVisitorOverstayAlerts($visitor->id);

        return response()->json([
            'message' => 'Visitor checked out via QR.',
            'visitor' => new VisitorResource($visitor->load('registrar')),
        ]);
    }
}
