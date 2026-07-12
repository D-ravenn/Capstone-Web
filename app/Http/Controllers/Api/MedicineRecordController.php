<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicineRecord\StoreMedicineRecordRequest;
use App\Http\Resources\MedicineRecordResource;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Services\InventoryStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MedicineRecordController extends Controller
{
    public function __construct(
        private readonly InventoryStockService $stockService,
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
                    $user->assignedBatches()->select('poultry_batches.id'),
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
            ->paginate(30);

        return MedicineRecordResource::collection($records);
    }

    /**
     * Record medicine administration and deduct stock atomically.
     */
    public function store(StoreMedicineRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $record = DB::transaction(function () use ($validated, $request) {
            $record = MedicineRecord::create([
                ...$validated,
                'recorded_by' => $request->user()->id,
            ]);

            $this->stockService->stockOut(
                InventoryItem::findOrFail($validated['inventory_item_id']),
                (float) $validated['quantity'],
                $request->user(),
                "Medicine record for batch {$record->batch->batch_code}",
            );

            return $record;
        });

        return response()->json([
            'message' => 'Medicine administration recorded.',
            'record' => new MedicineRecordResource($record->load(['batch.house', 'item', 'recorder'])),
        ], 201);
    }
}
