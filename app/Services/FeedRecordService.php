<?php

namespace App\Services;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FeedRecordService
{
    public function __construct(
        private readonly InventoryStockService $stockService,
    ) {}

    public function create(array $validated, User $user): FeedRecord
    {
        return DB::transaction(function () use ($validated, $user) {
            $record = FeedRecord::create([
                ...$validated,
                'recorded_by' => $user->id,
            ]);

            $this->stockService->stockOut(
                InventoryItem::findOrFail($validated['inventory_item_id']),
                (float) $validated['quantity'],
                $user,
                "Feed record for batch {$record->batch->batch_code}",
            );

            return $record;
        });
    }
}
