<?php

namespace App\Models;

use App\Enums\DiseaseDetectionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * AI-assisted health screening from an uploaded image.
 * Advisory only — never replaces veterinary diagnosis.
 */
#[Fillable([
    'poultry_house_id',
    'poultry_batch_id',
    'uploaded_by',
    'image_path',
    'original_name',
    'mime_type',
    'file_size',
    'status',
    'predicted_label',
    'confidence',
    'probabilities',
    'model_version',
    'advisory_notes',
    'disclaimer',
])]
class DiseaseDetection extends Model
{
    public const DISCLAIMER = 'This AI-assisted health screening compares the uploaded image to known visual patterns and reports a possible indication with a confidence score. It is advisory only and must never replace veterinarian diagnosis or professional veterinary advice. Final decisions remain with farm personnel. Consult a veterinarian for confirmation.';

    /** @var array<string, string> */
    public const LABEL_DISPLAY = [
        'cocci' => 'Coccidiosis',
        'ncd' => 'Newcastle Disease',
        'salmo' => 'Salmonella',
        'healthy' => 'Healthy',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'confidence' => 'decimal:2',
            'probabilities' => 'array',
            'status' => DiseaseDetectionStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (DiseaseDetection $detection) {
            if ($detection->image_path) {
                Storage::disk('public')->delete($detection->image_path);
            }
        });
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(PoultryHouse::class, 'poultry_house_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function displayLabel(): string
    {
        if ($this->predicted_label === null) {
            return '—';
        }

        return self::LABEL_DISPLAY[$this->predicted_label] ?? ucfirst($this->predicted_label);
    }

    public function isNonHealthy(): bool
    {
        return $this->predicted_label !== null && $this->predicted_label !== 'healthy';
    }
}
