<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'mortality_record_id',
    'image_path',
    'original_name',
    'mime_type',
    'file_size',
    'uploaded_by',
])]
class MortalityImage extends Model
{
    protected $table = 'mortality_images';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (MortalityImage $image) {
            if ($image->image_path) {
                Storage::disk('public')->delete($image->image_path);
            }
        });
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(MortalityRecord::class, 'mortality_record_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    /**
     * Backward compatibility for legacy code referencing path.
     */
    public function getPathAttribute(): ?string
    {
        return $this->image_path;
    }
}
