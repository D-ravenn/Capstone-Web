<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MedicineRecordService
{
    public function __construct(
        private readonly InventoryStockService $stockService,
    ) {}

    public function create(array $validated, User $user): MedicineRecord
    {
        return DB::transaction(function () use ($validated, $user) {
            $record = MedicineRecord::create([
                ...$validated,
                'recorded_by' => $user->id,
            ]);

            $this->stockService->stockOut(
                InventoryItem::findOrFail($validated['inventory_item_id']),
                (float) $validated['quantity'],
                $user,
                "Medicine record for batch {$record->batch->batch_code}",
            );

            return $record;
        });
    }
}
