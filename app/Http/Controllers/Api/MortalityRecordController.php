<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MortalityRecord\StoreMortalityRecordRequest;
use App\Http\Resources\MortalityRecordResource;
use App\Models\MortalityRecord;
use App\Services\MortalityRecordService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MortalityRecordController extends Controller
{
    public function __construct(
        private readonly MortalityRecordService $mortalityService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * List mortality records. Managers and secretaries see everything;
     * flockmen only see records for their assigned batches.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $records = MortalityRecord::query()
            ->with(['batch.house', 'recorder', 'images.uploader'])
            ->withCount('images')
            ->when($user->isFlockman(), function ($query) use ($user) {
                $query->whereIn(
                    'poultry_batch_id',
                    $user->accessibleBatchIds(),
                );
            })
            ->when($request->filled('batch_id'),
                fn ($query) => $query->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($query) => $query->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($query) => $query->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date')
            ->latest('id')
            ->paginate($this->perPage($request, 15));

        return MortalityRecordResource::collection($records);
    }

    /**
     * Record mortality, store required photo evidence, and decrement batch quantity.
     */
    public function store(StoreMortalityRecordRequest $request): JsonResponse
    {
        $result = $this->mortalityService->record(
            $request->validated(),
            $request->user(),
            $request->photoFiles(),
        );

        if (! $result->replayed) {
            $this->notifications->notifyMortalityRecorded($result->record->load('batch'));
        }

        return response()->json([
            'message' => $result->replayed
                ? 'Mortality already recorded.'
                : 'Mortality recorded.',
            'record' => new MortalityRecordResource($result->record),
        ], $result->replayed ? 200 : 201);
    }
}
