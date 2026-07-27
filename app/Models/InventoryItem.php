<?php

namespace App\Models;

use App\Enums\InventoryCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'category',
    'unit',
    'current_stock',
    'recorded_stock',
    'reorder_level',
    'critical_level',
    'expires_at',
    'description',
])]
class InventoryItem extends Model
{
    /** @use HasFactory<\Database\Factories\InventoryItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => InventoryCategory::class,
            'current_stock' => 'float',
            'recorded_stock' => 'float',
            'reorder_level' => 'float',
            'critical_level' => 'float',
            'expires_at' => 'date',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function canDeduct(float $quantity): bool
    {
        return $this->current_stock >= $quantity;
    }

    public function stockPercentage(): float
    {
        if ($this->reorder_level <= 0) {
            return 100.0;
        }

        return round(($this->current_stock / $this->reorder_level) * 100, 2);
    }

    public function hasTransactions(): bool
    {
        return $this->transactions()->exists();
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->reorder_level;
    }

    public function isCriticalStock(): bool
    {
        $critical = $this->critical_level;
        if ($critical === null) {
            $critical = round($this->reorder_level * 0.5, 2);
        }

        return $this->current_stock <= $critical;
    }

    public function daysUntilExpiry(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expires_at->startOfDay(), false);
    }

    public function scopeCategory(Builder $query, InventoryCategory $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'reorder_level');
    }

    public function scopeExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', now()->addDays($days))
            ->whereDate('expires_at', '>=', now());
    }
}
