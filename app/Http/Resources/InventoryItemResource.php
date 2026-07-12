<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\InventoryItem
 */
class InventoryItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'unit' => $this->unit,
            'current_stock' => $this->current_stock,
            'reorder_level' => $this->reorder_level,
            'critical_level' => $this->critical_level,
            'expires_at' => $this->expires_at?->toDateString(),
            'is_low_stock' => $this->isLowStock(),
            'is_critical_stock' => $this->isCriticalStock(),
            'days_until_expiry' => $this->daysUntilExpiry(),
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
