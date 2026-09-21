<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Operational weight-record payload for mobile/API clients.
 * Never includes pricing or projected-revenue fields.
 *
 * @mixin \App\Models\WeightRecord
 */
class WeightRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'record_date' => $this->record_date->toDateString(),
            'avg_weight_kg' => $this->avg_weight_kg,
            'birds_weighed' => $this->birds_weighed,
            'estimated_total_kg' => $this->estimated_total_kg,
            'weight_category' => $this->weight_category,
            'remarks' => $this->remarks,
            'batch' => $this->whenLoaded('batch', fn () => [
                'id' => $this->batch->id,
                'batch_code' => $this->batch->batch_code,
                'house_name' => $this->batch->house?->name,
            ]),
            'recorded_by' => $this->whenLoaded('recorder', fn () => [
                'id' => $this->recorder->id,
                'name' => $this->recorder->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
