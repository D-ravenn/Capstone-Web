<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'poultry_batch_id',
    'record_date',
    'avg_weight_kg',
    'birds_weighed',
    'estimated_total_kg',
    'weight_category',
    'remarks',
    'recorded_by',
    'client_uuid',
])]
class WeightRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'avg_weight_kg' => 'float',
            'estimated_total_kg' => 'float',
            'birds_weighed' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
