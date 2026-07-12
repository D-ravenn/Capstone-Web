<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\MortalityAnalysis
 */
class MortalityAnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'analysis_summary' => $this->analysis_summary,
            'recommendations' => $this->recommendations,
            'confidence_score' => $this->confidence_score,
            'risk_level' => $this->risk_level,
            'trend_indicator' => $this->trend_indicator,
            'metrics' => $this->metrics,
            'disclaimer' => $this->disclaimer,
            'mortality_record' => $this->whenLoaded('mortalityRecord', fn () => [
                'id' => $this->mortalityRecord->id,
                'death_count' => $this->mortalityRecord->death_count,
                'cause' => $this->mortalityRecord->cause,
                'record_date' => $this->mortalityRecord->record_date->toDateString(),
                'batch_code' => $this->mortalityRecord->batch?->batch_code,
            ]),
            'image' => $this->whenLoaded('image', fn () => $this->image ? [
                'id' => $this->image->id,
                'url' => $this->image->url(),
            ] : null),
            'analyzed_by' => $this->whenLoaded('analyzer', fn () => [
                'id' => $this->analyzer->id,
                'name' => $this->analyzer->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
