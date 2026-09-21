<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PoultryBatch
 */
class PoultryBatchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'batch_code' => $this->batch_code,

            'breed' => $this->breed,

            'supplier' => $this->supplier,

            'arrival_date' => $this->arrival_date?->toDateString(),

            'age_days' => $this->ageInDays(),

            'expected_harvest_date' => $this->expected_harvest_date?->toDateString(),

            'bird_count' => $this->bird_count,

            'current_population' => $this->current_population,

            'status' => $this->status->value,

            'status_label' => $this->status->label(),

            'remarks' => $this->remarks,

            // Operational harvest data only. Financial fields
            // (harvest_price_per_kg, estimated_harvest_revenue) are
            // intentionally excluded — Harvest is not a financial event.
            'harvest_date' => $this->harvest_date?->toDateString(),

            'birds_harvested' => $this->birds_harvested,

            'avg_harvest_weight_kg' => $this->avg_harvest_weight_kg,

            'total_harvest_kg' => $this->total_harvest_kg,

            'harvest_buyer' => $this->harvest_buyer,

            'harvest_recovery_count' => $this->harvestRecoveryCount(),

            'house' => $this->whenLoaded(
                'poultryHouse',
                fn () => [
                    'id' => $this->poultryHouse->id,
                    'name' => $this->poultryHouse->name,
                ]
            ),

            'flockmen' => $this->whenLoaded(
                'flockmen',
                fn () => $this->flockmen->map(fn ($user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                ])
            ),

            'created_at' => $this->created_at?->toIso8601String(),

            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
