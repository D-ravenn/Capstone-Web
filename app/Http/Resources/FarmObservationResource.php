<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\FarmObservation
 */
class FarmObservationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'observation' => $this->observation,
            'environmental_conditions' => $this->environmental_conditions,
            'observed_signs' => $this->observed_signs,
            'temperature' => $this->temperature,
            'humidity' => $this->humidity,
            'remarks' => $this->remarks,
            'record_date' => $this->record_date->toDateString(),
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
