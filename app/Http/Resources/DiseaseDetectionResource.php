<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DiseaseDetection
 */
class DiseaseDetectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value ?? $this->status,
            'predicted_label' => $this->predicted_label,
            'display_label' => $this->displayLabel(),
            'confidence' => $this->confidence !== null ? (float) $this->confidence : null,
            'probabilities' => $this->probabilities,
            'model_version' => $this->model_version,
            'advisory_notes' => $this->advisory_notes,
            'disclaimer' => $this->disclaimer,
            'image' => [
                'url' => $this->url(),
                'original_name' => $this->original_name,
                'mime_type' => $this->mime_type,
                'file_size' => $this->file_size,
            ],
            'poultry_house' => $this->whenLoaded('house', fn () => $this->house ? [
                'id' => $this->house->id,
                'name' => $this->house->name,
            ] : null),
            'poultry_batch' => $this->whenLoaded('batch', fn () => $this->batch ? [
                'id' => $this->batch->id,
                'batch_code' => $this->batch->batch_code,
            ] : null),
            'uploaded_by' => $this->whenLoaded('uploader', fn () => [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
