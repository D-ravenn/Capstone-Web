<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PoultryHouse
 */
class PoultryHouseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'capacity' => $this->capacity,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'display_status' => $this->displayStatus(),
            'display_status_label' => $this->displayStatusLabel(),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'active_batch_code' => $this->when(
                $this->relationLoaded('batches'),
                fn () => $this->activeBatch()?->batch_code,
            ),
            'flockmen' => $this->whenLoaded('flockmen', fn () => $this->flockmen->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
