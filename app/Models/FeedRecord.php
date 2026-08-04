<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable daily feed consumption log. Creating a record deducts the
 * quantity from inventory; records are never edited or deleted so the
 * audit trail stays intact.
 */
#[Fillable([
    'poultry_batch_id',
    'inventory_item_id',
    'quantity',
    'record_date',
    'remarks',
    'recorded_by',
    'client_uuid',
])]
class FeedRecord extends Model
{
    /** @use HasFactory<\Database\Factories\FeedRecordFactory> */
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
