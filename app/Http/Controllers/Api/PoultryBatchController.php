<?php

namespace App\Http\Controllers\Api;

use App\Enums\BatchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoultryBatch\StoreApiHarvestRequest;
use App\Http\Requests\PoultryBatch\StorePoultryBatchRequest;
use App\Http\Requests\PoultryBatch\UpdatePoultryBatchRequest;
use App\Http\Resources\PoultryBatchResource;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Services\HarvestBatchService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PoultryBatchController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly HarvestBatchService $harvestBatchService,
    ) {}
    /**
     * List batches with optional status/house filters and search.
     * Serves both current batches and batch history.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $batches = PoultryBatch::query()
            ->with(['poultryHouse', 'flockmen'])
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('house_id'),
                fn ($query) => $query->where('poultry_house_id', $request->integer('house_id')))
            ->when($request->filled('house_status'), function ($query) use ($request) {
                $houseStatus = $request->string('house_status');

                if ($houseStatus === 'active') {
                    $query->whereHas('poultryHouse', fn ($q) => $q->notArchived());
                } elseif ($houseStatus === 'archived') {
                    $query->whereHas('poultryHouse', fn ($q) => $q->archived());
                }
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q
                    ->where('batch_code', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%")
                    ->orWhere('supplier', 'like', "%{$search}%"));
            })
            ->orderByDesc('arrival_date')
            ->paginate($this->perPage($request, 15));

        return PoultryBatchResource::collection($batches);
    }

    public function store(StorePoultryBatchRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $house = PoultryHouse::query()->findOrFail($validated['poultry_house_id']);

        if ($response = $this->rejectIfHouseUnavailable($house)) {
            return $response;
        }

        $batch = DB::transaction(function () use ($validated, $house) {
            $batch = PoultryBatch::create([
                'batch_code' => PoultryBatch::nextBatchCode(),
                'poultry_house_id' => $validated['poultry_house_id'],
                'breed' => $validated['breed'],
                'supplier' => $validated['supplier'] ?? '',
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

        return response()->json([
            'message' => 'Poultry batch created successfully.',
            'batch' => new PoultryBatchResource($batch->load(['poultryHouse', 'flockmen'])),
        ], 201);
    }

    public function show(PoultryBatch $poultryBatch): JsonResponse
    {
        return response()->json([
            'batch' => new PoultryBatchResource($poultryBatch->load(['poultryHouse', 'flockmen'])),
        ]);
    }

    public function update(UpdatePoultryBatchRequest $request, PoultryBatch $poultryBatch): JsonResponse
    {
        if (! $poultryBatch->isGrowing()) {
            return response()->json([
                'message' => 'Finished batches can no longer be edited.',
            ], 422);
        }

        $validated = $request->validated();

        if ((int) $validated['poultry_house_id'] !== $poultryBatch->poultry_house_id) {
            $house = PoultryHouse::query()->findOrFail($validated['poultry_house_id']);

            if ($response = $this->rejectIfHouseUnavailable($house, $poultryBatch)) {
                return $response;
            }
        }

        DB::transaction(function () use ($poultryBatch, $validated) {
            // Keep current population in sync while no monitoring has occurred.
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

        return response()->json([
            'message' => 'Poultry batch updated successfully.',
            'batch' => new PoultryBatchResource($poultryBatch->fresh(['poultryHouse', 'flockmen'])),
        ]);
    }

    /**
     * Record the harvest of a growing batch (same operational Harvest
     * logic as the web Harvest form, via HarvestBatchService).
     */
    public function harvest(StoreApiHarvestRequest $request, PoultryBatch $poultryBatch): JsonResponse
    {
        if (! $poultryBatch->isGrowing()) {
            return response()->json([
                'message' => 'Only growing batches can be harvested.',
            ], 422);
        }

        try {
            $this->harvestBatchService->harvest($poultryBatch, $request->validated());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Batch harvest recorded successfully. Record Vitarich settlement separately under Finance when payment is confirmed.',
            'batch' => new PoultryBatchResource($poultryBatch->fresh(['poultryHouse', 'flockmen'])),
        ]);
    }

    /**
     * Close a growing batch that ended abnormally (e.g. disease loss).
     */
    public function close(PoultryBatch $poultryBatch): JsonResponse
    {
        if (! $poultryBatch->isGrowing()) {
            return response()->json([
                'message' => 'Only growing batches can be closed.',
            ], 422);
        }

        $poultryBatch->update(['status' => BatchStatus::Closed]);
        $this->notificationService->resolveBatchLifecycleAlerts($poultryBatch->id);

        return response()->json([
            'message' => 'Batch closed.',
            'batch' => new PoultryBatchResource($poultryBatch->load(['poultryHouse', 'flockmen'])),
        ]);
    }

    /**
     * Batches in poultry houses assigned to the authenticated flockman.
     */
    public function myBatches(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $batches = PoultryBatch::query()
            ->with(['poultryHouse', 'flockmen'])
            ->when($user->isFlockman(), function ($query) use ($user) {
                $query->whereIn('poultry_house_id', $user->assignedHouses()->select('poultry_houses.id'));
            })
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')),
                fn ($query) => $query->growing())
            ->orderByDesc('arrival_date')
            ->paginate($this->perPage($request, 15));

        return PoultryBatchResource::collection($batches);
    }

    private function rejectIfHouseUnavailable(PoultryHouse $house, ?PoultryBatch $exceptBatch = null): ?JsonResponse
    {
        if ($house->isArchived()) {
            return response()->json([
                'message' => 'Archived poultry houses cannot receive new batches.',
            ], 422);
        }

        if ($house->status === \App\Enums\HouseStatus::Maintenance) {
            return response()->json([
                'message' => 'Maintenance poultry houses cannot receive production batches.',
            ], 422);
        }

        $hasGrowingBatch = $house->batches()
            ->growing()
            ->when($exceptBatch, fn ($query) => $query->where('id', '!=', $exceptBatch->id))
            ->exists();

        if ($hasGrowingBatch) {
            return response()->json([
                'message' => 'This poultry house already has an active batch.',
            ], 422);
        }

        return null;
    }
}
