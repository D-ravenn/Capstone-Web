<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'visitor_name',
    'vehicle_info',
    'purpose',
    'visit_date',
    'time_in',
    'time_out',
    'qr_code',
    'qr_expires_at',
    'qr_active',
    'sanitation_checklist',
    'signature_path',
    'registered_by',
])]
class Visitor extends Model
{
    /** @use HasFactory<\Database\Factories\VisitorFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        $forgetCheckedInBadge = function (): void {
            app(\App\Services\SidebarBadgeService::class)->forgetCheckedInVisitors();
        };

        static::saved($forgetCheckedInBadge);
        static::deleted($forgetCheckedInBadge);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'qr_expires_at' => 'datetime',
            'qr_active' => 'boolean',
            'sanitation_checklist' => 'array',
        ];
    }

    public function signatureUrl(): ?string
    {
        return app(\App\Services\VisitorSignatureService::class)->viewUrl($this);
    }

    public function signaturePublicUrl(): ?string
    {
        return app(\App\Services\VisitorSignatureService::class)->url($this->signature_path);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function scanLogs(): HasMany
    {
        return $this->hasMany(VisitorScanLog::class)->latest('created_at');
    }

    public function isCheckedIn(): bool
    {
        return $this->time_out === null;
    }

    public function isQrExpired(): bool
    {
        return $this->qr_expires_at !== null && $this->qr_expires_at->isPast();
    }

    public function isQrValid(): bool
    {
        return $this->qr_active && ! $this->isQrExpired();
    }

    public static function nextQrCode(): string
    {
        $date = now()->format('Ymd');
        $sequence = static::query()
            ->where('qr_code', 'like', "V-{$date}-%")
            ->count() + 1;

        return sprintf('V-%s-%03d', $date, $sequence);
    }
}
