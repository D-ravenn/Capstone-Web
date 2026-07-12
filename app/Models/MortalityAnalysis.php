<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AI-assisted mortality analysis based on historical mortality records
 * and environmental observations. Advisory only — never replaces veterinary diagnosis.
 */
#[Fillable([
    'mortality_record_id',
    'mortality_record_image_id',
    'analysis_summary',
    'recommendations',
    'confidence_score',
    'risk_level',
    'trend_indicator',
    'metrics',
    'disclaimer',
    'analyzed_by',
])]
class MortalityAnalysis extends Model
{
    /** @use HasFactory<\Database\Factories\MortalityAnalysisFactory> */
    use HasFactory;

    public const DISCLAIMER = 'This AI-assisted analysis uses historical mortality records and environmental observations to generate advisory trends and risk indicators only. It must never replace veterinarian diagnosis or professional veterinary advice. Final decisions remain with farm personnel.';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'confidence_score' => 'integer',
            'metrics' => 'array',
        ];
    }

    public function mortalityRecord(): BelongsTo
    {
        return $this->belongsTo(MortalityRecord::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(MortalityImage::class, 'mortality_record_image_id');
    }

    public function analyzer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analyzed_by');
    }
}
