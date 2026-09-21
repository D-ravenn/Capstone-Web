<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MortalityRecordResource;
use App\Http\Resources\WeightRecordResource;
use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\MedicineRecord;
use App\Models\MortalityRecord;
use App\Models\OfflineSyncLog;
use App\Models\PoultryBatch;
use App\Models\WeightRecord;
use App\Services\OfflineSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Offline synchronization endpoints for mobile field recording.
 * Clients may pull recent server state and push queued local records.
 */
class SyncController extends Controller
{
    private const PULL_LIMIT = 500;

    public function __construct(
        private readonly OfflineSyncService $syncService,
    ) {}

    public function pull(Request $request): JsonResponse
    {
        $user = $request->user();

        // First mobile pull often omits `since`. Defaulting to 7 days would hide
        // seeded / older farm history and look like web and mobile disagreed.
        $since = $request->filled('since') ? $request->date('since') : null;

        $batchIds = $user->isFlockman()
            ? collect($user->accessibleBatchIds())
            : PoultryBatch::query()->pluck('id');

        $mortalityQuery = MortalityRecord::query()
            ->whereIn('poultry_batch_id', $batchIds)
            ->with(['batch.house', 'recorder', 'images.uploader'])
            ->withCount('images')
            ->latest('id')
            ->limit(self::PULL_LIMIT);

        if ($since !== null) {
            $mortalityQuery->where('updated_at', '>=', $since);
        }

        $mortalityRecords = $mortalityQuery->get();

        $feedQuery = FeedRecord::query()
            ->whereIn('poultry_batch_id', $batchIds)
            ->latest('id')
            ->limit(self::PULL_LIMIT);
        $medicineQuery = MedicineRecord::query()
            ->whereIn('poultry_batch_id', $batchIds)
            ->latest('id')
            ->limit(self::PULL_LIMIT);
        $observationQuery = FarmObservation::query()
            ->whereIn('poultry_batch_id', $batchIds)
            ->latest('id')
            ->limit(self::PULL_LIMIT);

        // Weight recording is Manager/Secretary only (matches web + API routes).
        $weightRecords = collect();
        if (! $user->isFlockman()) {
            $weightQuery = WeightRecord::query()
                ->whereIn('poultry_batch_id', $batchIds)
                ->with(['batch.house', 'recorder'])
                ->latest('id')
                ->limit(self::PULL_LIMIT);

            if ($since !== null) {
                $weightQuery->where('updated_at', '>=', $since);
            }

            $weightRecords = $weightQuery->get();
        }

        if ($since !== null) {
            $feedQuery->where('updated_at', '>=', $since);
            $medicineQuery->where('updated_at', '>=', $since);
            $observationQuery->where('updated_at', '>=', $since);
        }

        $payload = [
            'server_time' => now()->toIso8601String(),
            'batches' => PoultryBatch::query()
                ->with('house')
                ->when($user->isFlockman(), fn ($q) => $q->whereIn('id', $batchIds))
                ->get(),
            'feed_records' => $feedQuery->get(),
            'medicine_records' => $medicineQuery->get(),
            'mortality_records' => MortalityRecordResource::collection($mortalityRecords)->resolve(),
            'farm_observations' => $observationQuery->get(),
            'weight_records' => WeightRecordResource::collection($weightRecords)->resolve(),
        ];

        OfflineSyncLog::create([
            'user_id' => $user->id,
            'device_id' => $request->string('device_id')->toString() ?: null,
            'direction' => 'pull',
            'records_count' => collect($payload)->except('server_time')->sum(
                fn ($c) => is_countable($c) ? count($c) : 0,
            ),
            'payload_summary' => [
                'since' => $since?->toDateTimeString(),
                'full_history' => $since === null,
                'batches' => $payload['batches']->count(),
                'feed_records' => $payload['feed_records']->count(),
                'medicine_records' => $payload['medicine_records']->count(),
                'mortality_records' => $mortalityRecords->count(),
                'farm_observations' => $payload['farm_observations']->count(),
                'weight_records' => $weightRecords->count(),
                'mortality_with_photos' => $mortalityRecords->where('images_count', '>', 0)->count(),
            ],
            'synced_at' => now(),
        ]);

        return response()->json([
            'message' => 'Sync pull completed.',
            'data' => $payload,
        ]);
    }

    public function push(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['nullable', 'string', 'max:100'],
            'records' => ['required', 'array', 'max:100'],
            'records.*.type' => ['required', 'string', 'in:feed,medicine,mortality,mortality_photos,observation,weight'],
            'records.*.payload' => ['required', 'array'],
            'records.*.client_uuid' => ['nullable', 'string', 'max:100'],
        ]);

        // Persist every accepted offline queue type — never silently drop feed/medicine/observation.
        $syncResult = $this->syncService->pushRecords(
            $request->user(),
            $validated['records'],
        );

        $this->syncService->logPush(
            $request->user(),
            $validated['device_id'] ?? null,
            count($validated['records']),
            [
                'types' => collect($validated['records'])->pluck('type')->countBy()->all(),
                'durable_processed' => $syncResult['processed'],
                'durable_errors' => count($syncResult['errors']),
            ],
        );

        $status = $syncResult['errors'] === [] ? 200 : 207;

        return response()->json([
            'message' => $syncResult['errors'] === []
                ? 'Sync push completed.'
                : 'Sync push completed with some errors.',
            'accepted' => count($validated['records']),
            'processed' => $syncResult['processed'],
            'results' => $syncResult['results'],
            'errors' => $syncResult['errors'],
            'server_time' => now()->toIso8601String(),
        ], $status);
    }

    public function status(Request $request): JsonResponse
    {
        $logs = OfflineSyncLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('synced_at')
            ->limit(20)
            ->get();

        return response()->json([
            'message' => 'Sync status retrieved.',
            'data' => $logs,
        ]);
    }
}
