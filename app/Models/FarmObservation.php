<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'poultry_batch_id',
    'observation',
    'environmental_conditions',
    'observed_signs',
    'temperature',
    'humidity',
    'remarks',
    'record_date',
    'recorded_by',
    'client_uuid',
])]
class FarmObservation extends Model
{
    /** @use HasFactory<\Database\Factories\FarmObservationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'temperature' => 'float',
            'humidity' => 'float',
            'observed_signs' => 'array',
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
