<?php

namespace App\Services;

use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Cache;

/**
 * Unread notification badge counts for the web sidebar.
 * Module counts help managers see which operational area needs attention.
 */
class SidebarBadgeService
{
    private const CHECKED_IN_VISITORS_CACHE_KEY = 'sidebar.badges.checked_in_visitors';

    /**
     * @return array{notifications: int, inventory: int, feed: int, medicine: int, mortality: int, disease: int, observations: int, visitors: int, batches: int, users: int}
     */
    public function unreadCountsFor(User $user): array
    {
        $cacheKey = "sidebar.badges.{$user->id}";

        $counts = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($user) {
            $counts = [
                'notifications' => 0,
                'inventory' => 0,
                'feed' => 0,
                'medicine' => 0,
                'mortality' => 0,
                'disease' => 0,
                'observations' => 0,
                'visitors' => 0,
                'batches' => 0,
                'users' => 0,
            ];

            // Prominent badges: unread + active + actionable warning/critical
            // (ApprovalRequest remains actionable even when stored as informational.)
            $byType = AppNotification::query()
                ->where('user_id', $user->id)
                ->unread()
                ->where(function ($query) {
                    $query->whereIn('priority', [
                        NotificationPriority::Warning->value,
                        NotificationPriority::Critical->value,
                    ])->orWhere('type', NotificationType::ApprovalRequest->value);
                })
                ->selectRaw('type, COUNT(*) as aggregate')
                ->groupBy('type')
                ->pluck('aggregate', 'type');

            foreach ($byType as $typeValue => $aggregate) {
                $type = NotificationType::tryFrom((string) $typeValue);
                if ($type === null || ! $type->countsTowardSidebarBadge()) {
                    continue;
                }

                $count = (int) $aggregate;
                $counts['notifications'] += $count;

                $key = $type->sidebarBadgeKey();

                if ($key !== null && array_key_exists($key, $counts)) {
                    $counts[$key] += $count;
                }
            }

            return $counts;
        });

        // Live operational count: visitors still on-site stay visible in the sidebar.
        $counts['visitors'] = max($counts['visitors'], $this->checkedInVisitorCount());

        return $counts;
    }

    public function checkedInVisitorCount(): int
    {
        return (int) Cache::remember(
            self::CHECKED_IN_VISITORS_CACHE_KEY,
            now()->addSeconds(20),
            fn () => Visitor::query()->whereNull('time_out')->count()
        );
    }

    public function forgetCheckedInVisitors(): void
    {
        Cache::forget(self::CHECKED_IN_VISITORS_CACHE_KEY);
    }

    public function forget(User $user): void
    {
        $this->forgetForUserId($user->id);
    }

    public function forgetForUserId(int $userId): void
    {
        Cache::forget("sidebar.badges.{$userId}");
    }

    public function formatCount(int $count): string
    {
        if ($count > 99) {
            return '99+';
        }

        return (string) $count;
    }

    /**
     * Human-readable tooltip describing what a sidebar badge count means.
     */
    public function tooltipFor(string $key, int $count): string
    {
        if ($count <= 0) {
            return '';
        }

        $checkedIn = $key === 'visitors' ? $this->checkedInVisitorCount() : 0;

        return match ($key) {
            'notifications' => $this->pluralize($count, 'active unread alert requires attention', 'active unread alerts require attention'),
            'inventory' => $this->pluralize($count, 'inventory item needs restocking', 'inventory items need restocking'),
            'feed' => $this->pluralize($count, 'feed record requiring attention', 'feed records requiring attention'),
            'medicine' => $this->pluralize($count, 'medicine alert requiring attention', 'medicine alerts requiring attention'),
            'mortality' => $this->pluralize($count, 'mortality alert requiring attention', 'mortality alerts requiring attention'),
            'disease' => $this->pluralize($count, 'health screening requires review', 'health screenings require review'),
            'observations' => $this->pluralize($count, 'environmental alert requiring attention', 'environmental alerts requiring attention'),
            'visitors' => $checkedIn > 0 && $checkedIn >= $count
                ? $this->pluralize($count, 'visitor currently checked in', 'visitors currently checked in')
                : $this->pluralize($count, 'visitor alert requiring attention', 'visitor alerts requiring attention'),
            'batches' => $this->pluralize($count, 'batch alert requiring attention', 'batch alerts requiring attention'),
            'users' => $this->pluralize($count, 'pending approval requires review', 'pending approvals require review'),
            default => $this->pluralize($count, 'item requiring attention', 'items requiring attention'),
        };
    }

    private function pluralize(int $count, string $singular, string $plural): string
    {
        return $count.' '.($count === 1 ? $singular : $plural);
    }
}
