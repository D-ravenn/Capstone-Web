<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicineRecord\StoreMedicineRecordRequest;
use App\Http\Resources\MedicineRecordResource;
use App\Models\MedicineRecord;
use App\Services\MedicineRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MedicineRecordController extends Controller
{
    public function __construct(
        private readonly MedicineRecordService $medicineRecordService,
    ) {}

    /**
     * List medicine records. Managers and secretaries see everything;
     * flockmen only records for their assigned batches.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $records = MedicineRecord::query()
            ->with(['batch.house', 'item', 'recorder'])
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

        return MedicineRecordResource::collection($records);
    }

    /**
     * Record medicine administration and deduct stock atomically.
     */
    public function store(StoreMedicineRecordRequest $request): JsonResponse
    {
        $result = $this->medicineRecordService->create(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'message' => $result->replayed
                ? 'Medicine administration already recorded.'
                : 'Medicine administration recorded.',
            'record' => new MedicineRecordResource($result->record),
        ], $result->replayed ? 200 : 201);
    }
}
