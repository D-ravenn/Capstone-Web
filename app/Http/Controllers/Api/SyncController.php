<?php



namespace App\Http\Controllers\Api;



use App\Http\Controllers\Controller;

use App\Http\Resources\MortalityRecordResource;

use App\Http\Resources\VisitorResource;

use App\Models\FarmObservation;

use App\Models\FeedRecord;

use App\Models\MedicineRecord;

use App\Models\MortalityRecord;

use App\Models\OfflineSyncLog;

use App\Models\PoultryBatch;

use App\Services\OfflineSyncService;

use Illuminate\Http\JsonResponse;

use Illuminate\Http\Request;



/**

 * Offline synchronization endpoints for mobile field recording.

 * Clients may pull recent server state and push queued local records.

 */

class SyncController extends Controller

{

    public function __construct(

        private readonly OfflineSyncService $syncService,

    ) {}



    public function pull(Request $request): JsonResponse

    {

        $user = $request->user();

        $since = $request->date('since') ?? now()->subDays(7);



        $batchIds = $user->isFlockman()

            ? $user->assignedBatches()->pluck('poultry_batches.id')

            : PoultryBatch::query()->pluck('id');



        $mortalityRecords = MortalityRecord::query()

            ->whereIn('poultry_batch_id', $batchIds)

            ->where('updated_at', '>=', $since)

            ->with(['batch.house', 'recorder', 'images.uploader'])

            ->withCount('images')

            ->latest('id')

            ->limit(200)

            ->get();



        $payload = [

            'server_time' => now()->toIso8601String(),

            'batches' => PoultryBatch::query()

                ->with('house')

                ->when($user->isFlockman(), fn ($q) => $q->whereIn('id', $batchIds))

                ->get(),

            'feed_records' => FeedRecord::query()

                ->whereIn('poultry_batch_id', $batchIds)

                ->where('updated_at', '>=', $since)

                ->latest('id')

                ->limit(200)

                ->get(),

            'medicine_records' => MedicineRecord::query()

                ->whereIn('poultry_batch_id', $batchIds)

                ->where('updated_at', '>=', $since)

                ->latest('id')

                ->limit(200)

                ->get(),

            'mortality_records' => MortalityRecordResource::collection($mortalityRecords)->resolve(),

            'farm_observations' => FarmObservation::query()

                ->whereIn('poultry_batch_id', $batchIds)

                ->where('updated_at', '>=', $since)

                ->latest('id')

                ->limit(200)

                ->get(),

        ];



        OfflineSyncLog::create([

            'user_id' => $user->id,

            'device_id' => $request->string('device_id')->toString() ?: null,

            'direction' => 'pull',

            'records_count' => collect($payload)->except('server_time')->sum(fn ($c) => is_countable($c) ? count($c) : 0),

            'payload_summary' => [

                'since' => $since->toDateTimeString(),

                'batches' => $payload['batches']->count(),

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

            'records.*.type' => ['required', 'string', 'in:feed,medicine,mortality,mortality_photos,observation'],

            'records.*.payload' => ['required', 'array'],

            'records.*.client_uuid' => ['nullable', 'string', 'max:100'],

        ]);



        $durable = collect($validated['records'])

            ->filter(fn (array $record) => in_array($record['type'], ['mortality', 'mortality_photos'], true))

            ->values()

            ->all();



        $syncResult = $durable === []

            ? ['processed' => 0, 'results' => [], 'errors' => []]

            : $this->syncService->pushRecords($request->user(), $durable);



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

            'logs' => $logs,

            'server_time' => now()->toIso8601String(),

        ]);

    }

}


