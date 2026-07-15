<?php

namespace App\Models;

use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'icon',
    'priority',
    'title',
    'message',
    'poultry_house_id',
    'poultry_batch_id',
    'data',
    'read_at',
    'archived_at',
])]
class AppNotification extends Model
{
    /** @use HasFactory<\Database\Factories\AppNotificationFactory> */
    use HasFactory;

    protected $table = 'notifications';

    protected static function booted(): void
    {
        $forgetBadges = function (AppNotification $notification): void {
            if ($notification->user_id) {
                app(\App\Services\SidebarBadgeService::class)
                    ->forgetForUserId((int) $notification->user_id);
            }
        };

        static::saved($forgetBadges);
        static::deleted($forgetBadges);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'priority' => NotificationPriority::class,
            'data' => 'array',
            'read_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function poultryHouse(): BelongsTo
    {
        return $this->belongsTo(PoultryHouse::class);
    }

    public function poultryBatch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function statusLabel(): string
    {
        if ($this->isArchived()) {
            return 'Archived';
        }

        return $this->isRead() ? 'Read' : 'Unread';
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }

    public function archive(): void
    {
        if ($this->archived_at === null) {
            $this->update([
                'archived_at' => now(),
                'read_at' => $this->read_at ?? now(),
            ]);
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at')->whereNull('archived_at');
    }
}
