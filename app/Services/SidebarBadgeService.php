<?php

namespace App\Services;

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

            $byType = AppNotification::query()
                ->where('user_id', $user->id)
                ->unread()
                ->selectRaw('type, COUNT(*) as aggregate')
                ->groupBy('type')
                ->pluck('aggregate', 'type');

            foreach ($byType as $typeValue => $aggregate) {
                $count = (int) $aggregate;
                $counts['notifications'] += $count;

                $type = NotificationType::tryFrom((string) $typeValue);
                $key = $type?->sidebarBadgeKey();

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
}
