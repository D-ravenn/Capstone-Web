<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\MortalityRecord
 */
class MortalityRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $photos = $this->whenLoaded(
            'images',
            fn () => MortalityImageResource::collection($this->images)->resolve(),
            null,
        );

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'death_count' => $this->death_count,
            'deaths_am' => $this->deaths_am,
            'deaths_pm' => $this->deaths_pm,
            'cause' => $this->cause,
            'description' => $this->description,
            'record_date' => $this->record_date->toDateString(),
            'photo_count' => $this->when(isset($this->images_count), fn () => (int) $this->images_count),
            'batch' => $this->whenLoaded('batch', fn () => [
                'id' => $this->batch->id,
                'batch_code' => $this->batch->batch_code,
                'house_name' => $this->batch->house?->name,
                'current_quantity' => $this->batch->current_quantity,
            ]),
            'photos' => $photos,
            'images' => $photos,
            'recorded_by' => $this->whenLoaded('recorder', fn () => [
                'id' => $this->recorder->id,
                'name' => $this->recorder->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
