<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\AppNotification
 */
class AppNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'icon' => $this->icon ?? $this->type->icon(),
            'priority' => $this->priority?->value ?? 'informational',
            'priority_label' => $this->priority?->label() ?? 'Informational',
            'title' => $this->title,
            'message' => $this->message,
            'poultry_house' => $this->whenLoaded('poultryHouse', fn () => $this->poultryHouse ? [
                'id' => $this->poultryHouse->id,
                'name' => $this->poultryHouse->name,
            ] : null),
            'poultry_batch' => $this->whenLoaded('poultryBatch', fn () => $this->poultryBatch ? [
                'id' => $this->poultryBatch->id,
                'batch_code' => $this->poultryBatch->batch_code,
            ] : null),
            'data' => $this->data,
            'status' => $this->statusLabel(),
            'is_read' => $this->isRead(),
            'is_archived' => $this->isArchived(),
            'read_at' => $this->read_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
