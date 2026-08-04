<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable medicine administration log. Creating a record deducts the
 * quantity from inventory, mirroring FeedRecord.
 */
#[Fillable([
    'poultry_batch_id',
    'inventory_item_id',
    'quantity',
    'dosage',
    'purpose',
    'record_date',
    'remarks',
    'recorded_by',
    'client_uuid',
])]
class MedicineRecord extends Model
{
    /** @use HasFactory<\Database\Factories\MedicineRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'record_date' => 'date',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
