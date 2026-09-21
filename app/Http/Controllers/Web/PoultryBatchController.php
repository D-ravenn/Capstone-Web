<?php

namespace App\Http\Controllers\Web;

use App\Enums\BatchStatus;
use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\PoultryBatch\StorePoultryBatchRequest;
use App\Http\Requests\PoultryBatch\UpdatePoultryBatchRequest;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PoultryBatchController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notificationService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $batches = PoultryBatch::query()
            ->with(['poultryHouse', 'flockmen', 'weightRecords' => fn ($q) => $q->latest('record_date')->limit(1)])
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('house_id'),
                fn ($query) => $query->where('poultry_house_id', $request->integer('house_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q
                    ->where('batch_code', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%")
                    ->orWhere('supplier', 'like', "%{$search}%"));
            })
            ->orderByDesc('arrival_date')
            ->paginate($this->perPage($request, 20))
            ->withQueryString();

        return view('web.poultry-batches.index', [
            'batches' => $batches,
            'houses' => PoultryHouse::query()->notArchived()->orderBy('name')->get()->unique(fn ($h) => strtolower($h->name))->values(),
            'statuses' => BatchStatus::cases(),
            'filters' => $request->only(['search', 'status', 'house_id']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $houses = PoultryHouse::query()
            ->with('flockmen')
            ->notArchived()
            ->orderBy('name')
            ->get()
            ->unique(fn ($h) => strtolower($h->name))
            ->values();

        $selectedHouseId = $request->integer('house');
        if ($selectedHouseId && ! $houses->contains('id', $selectedHouseId)) {
            $selectedHouseId = 0;
        }

        return view('web.poultry-batches.create', [
            'houses' => $houses,
            'selectedHouseId' => $selectedHouseId ?: null,
        ]);
    }

    public function store(StorePoultryBatchRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validated();
        $house = PoultryHouse::query()->findOrFail($validated['poultry_house_id']);

        if ($message = $this->houseUnavailableMessage($house)) {
            return back()->withInput()->with('error', $message);
        }

        $batch = DB::transaction(function () use ($validated, $house) {
            $batch = PoultryBatch::create([
                'batch_code' => PoultryBatch::nextBatchCode(),
                'poultry_house_id' => $validated['poultry_house_id'],
                'breed' => $validated['breed'],
                'supplier' => $validated['supplier'] ?? '',
                'supplier_company' => $validated['supplier_company'] ?? 'Vitarich',
                'arrival_date' => $validated['arrival_date'],
                'expected_harvest_date' => $validated['expected_harvest_date']
                    ?? PoultryBatch::expectedHarvestDateFrom($validated['arrival_date']),
                'bird_count' => $validated['bird_count'],
                'current_population' => $validated['bird_count'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            // House staff is the source of truth for flockman access.
            $batch->flockmen()->sync($house->flockmen()->pluck('users.id')->all());

            return $batch;
        });

        return redirect()->route('web.poultry-batches.show', $batch)
            ->with('success', 'Poultry batch created successfully.');
    }

    public function show(Request $request, PoultryBatch $poultryBatch): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $poultryBatch->load(['poultryHouse.flockmen', 'flockmen', 'weightRecords']);

        return view('web.poultry-batches.show', [
            'batch' => $poultryBatch,
            'analytics' => app(\App\Services\BatchAnalyticsService::class)->forBatch($poultryBatch),
        ]);
    }

    public function edit(Request $request, PoultryBatch $poultryBatch): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $poultryBatch->isGrowing()) {
            return redirect()->route('web.poultry-batches.show', $poultryBatch)
                ->with('error', 'Finished batches can no longer be edited.');
        }

        $poultryBatch->load(['flockmen', 'poultryHouse.flockmen']);

        return view('web.poultry-batches.edit', [
            'batch' => $poultryBatch,
            'houses' => PoultryHouse::query()
                ->with('flockmen')
                ->notArchived()
                ->orderBy('name')
                ->get()
                ->unique(fn ($h) => strtolower($h->name))
                ->values(),
        ]);
    }

    public function update(UpdatePoultryBatchRequest $request, PoultryBatch $poultryBatch): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $poultryBatch->isGrowing()) {
            return redirect()->route('web.poultry-batches.show', $poultryBatch)
                ->with('error', 'Finished batches can no longer be edited.');
        }

        $validated = $request->validated();

        if ((int) $validated['poultry_house_id'] !== $poultryBatch->poultry_house_id) {
            $house = PoultryHouse::query()->findOrFail($validated['poultry_house_id']);

            if ($message = $this->houseUnavailableMessage($house, $poultryBatch)) {
                return back()->withInput()->with('error', $message);
            }
        }

        DB::transaction(function () use ($poultryBatch, $validated) {
            if ($poultryBatch->current_population === $poultryBatch->bird_count) {
                $poultryBatch->current_population = $validated['bird_count'];
            }

            $houseChanged = (int) $validated['poultry_house_id'] !== $poultryBatch->poultry_house_id;

            $poultryBatch->fill([
                'poultry_house_id' => (int) $validated['poultry_house_id'],
                'breed' => $validated['breed'],
                'supplier' => $validated['supplier'] ?? '',
                'arrival_date' => $validated['arrival_date'],
                'expected_harvest_date' => $validated['expected_harvest_date'] ?? null,
                'bird_count' => (int) $validated['bird_count'],
                'remarks' => $validated['remarks'] ?? null,
            ])->save();

            if ($houseChanged) {
                $poultryBatch->flockmen()->sync(
                    $poultryBatch->poultryHouse->flockmen()->pluck('users.id')->all(),
                );
            }
        });

        return redirect()->route('web.poultry-batches.show', $poultryBatch)
            ->with('success', 'Poultry batch updated successfully.');
    }

    public function harvest(Request $request, PoultryBatch $poultryBatch): RedirectResponse
    {
        return redirect()->route('web.poultry-batches.harvest-form', $poultryBatch);
    }

    public function close(Request $request, PoultryBatch $poultryBatch): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can close batches.');
        }

        if (! $poultryBatch->isGrowing()) {
            return back()->with('error', 'Only growing batches can be closed.');
        }

        $poultryBatch->update(['status' => BatchStatus::Closed]);
        $this->notificationService->resolveBatchLifecycleAlerts($poultryBatch->id);

        $this->auditLog->log(AuditAction::CloseBatch, $request->user(), $poultryBatch, [], $request);

        return back()->with('success', 'Batch closed. Historical records remain available.');
    }

    private function houseUnavailableMessage(PoultryHouse $house, ?PoultryBatch $exceptBatch = null): ?string
    {
        if ($house->isArchived()) {
            return 'Archived poultry houses cannot receive new batches.';
        }

        if ($house->status === \App\Enums\HouseStatus::Maintenance) {
            return 'Maintenance poultry houses cannot receive production batches.';
        }

        $hasGrowingBatch = $house->batches()
            ->growing()
            ->when($exceptBatch, fn ($query) => $query->where('id', '!=', $exceptBatch->id))
            ->exists();

        if ($hasGrowingBatch) {
            return 'This poultry house already has an active batch.';
        }

        return null;
    }
}
