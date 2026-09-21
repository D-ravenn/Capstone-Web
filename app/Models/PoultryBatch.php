<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'batch_code',
    'poultry_house_id',
    'breed',
    'supplier',
    'supplier_company',
    'arrival_date',
    'expected_harvest_date',
    'harvest_buyer',
    'harvest_date',
    'birds_harvested',
    'avg_harvest_weight_kg',
    'total_harvest_kg',
    'harvest_price_per_kg',
    'estimated_harvest_revenue',
    'bird_count',
    'current_population',
    'status',
    'remarks',
])]
class PoultryBatch extends Model
{
    use HasFactory;

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'growing',
    ];

    /**
     * Cast model attributes.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arrival_date' => 'date',
            'expected_harvest_date' => 'date',
            'harvest_date' => 'date',
            'bird_count' => 'integer',
            'current_population' => 'integer',
            'birds_harvested' => 'integer',
            'avg_harvest_weight_kg' => 'float',
            'total_harvest_kg' => 'float',
            'harvest_price_per_kg' => 'float',
            'estimated_harvest_revenue' => 'float',
            'status' => BatchStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The poultry house where this batch is raised.
     */
    public function poultryHouse(): BelongsTo
    {
        return $this->belongsTo(PoultryHouse::class);
    }

    /**
     * Alias used by resources and dashboard summaries.
     */
    public function house(): BelongsTo
    {
        return $this->poultryHouse();
    }

    /**
     * Assigned flockmen.
     */
    public function flockmen(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'batch_assignments'
        )->withTimestamps();
    }

    /**
     * Feed consumption records.
     */
    public function feedRecords(): HasMany
    {
        return $this->hasMany(FeedRecord::class);
    }

    /**
     * Medicine administration records.
     */
    public function medicineRecords(): HasMany
    {
        return $this->hasMany(MedicineRecord::class);
    }

    /**
     * Daily mortality records.
     */
    public function mortalityRecords(): HasMany
    {
        return $this->hasMany(MortalityRecord::class);
    }

    /**
     * Daily farm observations.
     */
    public function farmObservations(): HasMany
    {
        return $this->hasMany(FarmObservation::class);
    }

    public function weightRecords(): HasMany
    {
        return $this->hasMany(WeightRecord::class)->orderBy('record_date');
    }

    public function latestWeightRecord(): ?WeightRecord
    {
        return $this->weightRecords()->latest('record_date')->first();
    }

    public function averageWeightKg(): ?float
    {
        $latest = $this->latestWeightRecord();

        return $latest?->avg_weight_kg ?? $this->avg_harvest_weight_kg;
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Generate the next sequential batch code.
     *
     * Example:
     * PB-000001
     * PB-000002
     */
    public static function nextBatchCode(): string
    {
        $latest = static::query()
    ->orderByDesc('batch_code')
    ->first();

        if ($latest === null) {
            return 'PB-000001';
        }

        $numericPart = (int) preg_replace('/\D/', '', $latest->batch_code);

        return sprintf('PB-%06d', $numericPart + 1);
    }

    public static function expectedHarvestDateFrom(string $arrivalDate): string
    {
        return \Illuminate\Support\Carbon::parse($arrivalDate)
            ->addDays(FarmSetting::harvestAgeDays())
            ->toDateString();
    }

    /**
     * Current age of the flock.
     */
    public function ageInDays(): int
    {
        return $this->arrival_date->diffInDays(today());
    }

    public function isGrowing(): bool
    {
        return $this->status === BatchStatus::Growing;
    }

    public function isHarvested(): bool
    {
        return $this->status === BatchStatus::Harvested;
    }

    public function isClosed(): bool
    {
        return $this->status === BatchStatus::Closed;
    }

    public function isActive(): bool
    {
        return $this->status === BatchStatus::Growing;
    }

    public function hasAssignedFlockmen(): bool
    {
        return $this->flockmen()->exists();
    }

    public function remainingBirds(): int
    {
        return $this->current_population;
    }

    /**
     * Compatibility alias for older controllers/resources.
     */
    public function getCurrentQuantityAttribute(): int
    {
        return (int) $this->current_population;
    }

    public function mortalityCount(): int
    {
        return max(0, $this->bird_count - $this->current_population);
    }

    public function mortalityRate(): float
    {
        if ($this->bird_count === 0) {
            return 0.0;
        }

        return round(($this->mortalityCount() / $this->bird_count) * 100, 2);
    }

    /**
     * Harvest Recovery = harvested bird count × 0.95 (confirmed farm formula).
     */
    public function harvestRecoveryCount(): ?int
    {
        if (! $this->birds_harvested) {
            return null;
        }

        return (int) round($this->birds_harvested * 0.95);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Only active (growing) batches.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', BatchStatus::Growing);
    }

    /**
     * Only active batches.
     */
    public function scopeGrowing(Builder $query): Builder
    {
        return $query->where('status', BatchStatus::Growing);
    }

    /**
     * Harvested batches.
     */
    public function scopeHarvested(Builder $query): Builder
    {
        return $query->where('status', BatchStatus::Harvested);
    }

    /**
     * Closed batches.
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', BatchStatus::Closed);
    }

    public function scopeByHouse(Builder $query, int $houseId): Builder
    {
        return $query->where('poultry_house_id', $houseId);
    }

    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc('arrival_date');
    }

    public function scopeOldest(Builder $query): Builder
    {
        return $query->orderBy('arrival_date');
    }
}
