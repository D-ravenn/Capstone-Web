<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Weight\StoreApiWeightRecordRequest;
use App\Http\Resources\WeightRecordResource;
use App\Models\WeightRecord;
use App\Services\WeightRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WeightRecordController extends Controller
{
    public function __construct(
        private readonly WeightRecordService $weightRecordService,
    ) {}

    /**
     * List weight records for Manager and Secretary.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $records = WeightRecord::query()
            ->with(['batch.house', 'recorder'])
            ->when($request->filled('batch_id'),
                fn ($query) => $query->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($query) => $query->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($query) => $query->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date')
            ->latest('id')
            ->paginate($this->perPage($request, 15));

        return WeightRecordResource::collection($records);
    }

    /**
     * Record a batch weight sample (Manager and Secretary only).
     */
    public function store(StoreApiWeightRecordRequest $request): JsonResponse
    {
        $result = $this->weightRecordService->create(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'message' => $result->replayed
                ? 'Weight record already saved.'
                : 'Weight record saved.',
            'record' => new WeightRecordResource($result->record),
        ], $result->replayed ? 200 : 201);
    }
}
