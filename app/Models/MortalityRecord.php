<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MortalityRecord;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Services\MortalityImageService;

/**
 * Immutable mortality log. Creating a record decrements the batch's
 * current_quantity atomically.
 */
#[Fillable([
    'poultry_batch_id',
    'death_count',
    'deaths_am',
    'deaths_pm',
    'cause',
    'description',
    'record_date',
    'recorded_by',
    'client_uuid',
])]
class MortalityRecord extends Model
{
    /** @use HasFactory<\Database\Factories\MortalityRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'death_count' => 'integer',
            'deaths_am' => 'integer',
            'deaths_pm' => 'integer',
            'record_date' => 'date',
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

    public function images(): HasMany
    {
        return $this->hasMany(MortalityImage::class);
    }

    public function photos(): HasMany
    {
        return $this->images();
    }

    protected static function booted(): void
    {
        static::deleting(function (MortalityRecord $record) {
            app(MortalityImageService::class)->deleteAllForRecord($record);
        });
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(MortalityAnalysis::class);
    }
}
