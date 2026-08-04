<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedRecord\StoreFeedRecordRequest;
use App\Http\Resources\FeedRecordResource;
use App\Models\FeedRecord;
use App\Services\FeedRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FeedRecordController extends Controller
{
    public function __construct(
        private readonly FeedRecordService $feedRecordService,
    ) {}

    /**
     * List feed records. Managers and secretaries see everything;
     * flockmen only see records for their assigned batches.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $records = FeedRecord::query()
            ->with(['batch.house', 'item', 'recorder'])
            ->when($user->isFlockman(), function ($query) use ($user) {
                $query->whereIn('poultry_batch_id', $user->accessibleBatchIds());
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

        return FeedRecordResource::collection($records);
    }

    /**
     * Record feed consumption and deduct it from inventory atomically.
     */
    public function store(StoreFeedRecordRequest $request): JsonResponse
    {
        $result = $this->feedRecordService->create(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'message' => $result->replayed
                ? 'Feed consumption already recorded.'
                : 'Feed consumption recorded.',
            'record' => new FeedRecordResource($result->record),
        ], $result->replayed ? 200 : 201);
    }
}
