<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Enums\HouseStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'capacity', 'description', 'image_path', 'status', 'archived_at'])]
class PoultryHouse extends Model
{
    /** @use HasFactory<\Database\Factories\PoultryHouseFactory> */
    use HasFactory;

    /**
     * Default status so newly created models are consistent with the
     * database default before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'status' => HouseStatus::class,
            'archived_at' => 'datetime',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(PoultryBatch::class);
    }

    public function flockmen(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'house_assignments')->withTimestamps();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function activeBatch(): ?PoultryBatch
    {
        if ($this->relationLoaded('batches')) {
            return $this->batches->first();
        }

        return $this->batches()
            ->where('status', BatchStatus::Growing)
            ->latest('arrival_date')
            ->first();
    }

    public function displayStatus(): string
    {
        if ($this->isArchived()) {
            return 'archived';
        }

        if ($this->activeBatch() !== null) {
            return 'occupied';
        }

        if ($this->status === HouseStatus::Maintenance) {
            return 'maintenance';
        }

        return 'empty';
    }

    public function displayStatusLabel(): string
    {
        return match ($this->displayStatus()) {
            'archived' => 'Archived',
            'occupied' => 'Occupied',
            'maintenance' => 'Maintenance',
            default => 'Empty',
        };
    }

    public function canReceiveBatch(): bool
    {
        if ($this->isArchived() || $this->status === HouseStatus::Maintenance) {
            return false;
        }

        return $this->activeBatch() === null;
    }

    public function batchPlacementBlockedReason(): ?string
    {
        if ($this->isArchived()) {
            return 'Archived poultry houses cannot receive new batches.';
        }

        if ($this->status === HouseStatus::Maintenance) {
            return 'Maintenance poultry houses cannot receive production batches.';
        }

        if ($this->activeBatch() !== null) {
            return 'This poultry house already has an active batch.';
        }

        return null;
    }

    public function imageUrl(): string
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return asset('storage/'.$this->image_path);
        }

        return asset('images/house-placeholder.svg');
    }
}
