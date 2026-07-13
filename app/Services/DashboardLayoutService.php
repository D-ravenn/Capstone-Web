<?php

namespace App\Services;

use App\Models\User;

class DashboardLayoutService
{
    /**
     * @return list<array{id: string, collapsed: bool, minimized: bool}>
     */
    public function defaultLayout(): array
    {
        return [
            ['id' => 'kpi_summary', 'collapsed' => false, 'minimized' => false],
            ['id' => 'todays_farm_summary', 'collapsed' => false, 'minimized' => false],
            ['id' => 'todays_tasks', 'collapsed' => false, 'minimized' => false],
            ['id' => 'farm_health', 'collapsed' => false, 'minimized' => false],
            ['id' => 'mortality_trend', 'collapsed' => false, 'minimized' => false],
            ['id' => 'feed_trend', 'collapsed' => false, 'minimized' => false],
            ['id' => 'batch_population', 'collapsed' => false, 'minimized' => false],
            ['id' => 'inventory_alerts', 'collapsed' => false, 'minimized' => false],
            ['id' => 'recent_observations', 'collapsed' => false, 'minimized' => false],
            ['id' => 'notifications', 'collapsed' => false, 'minimized' => false],
            ['id' => 'recent_activity', 'collapsed' => false, 'minimized' => false],
        ];
    }

    /**
     * @return list<array{id: string, collapsed: bool, minimized: bool}>
     */
    public function allWidgets(): array
    {
        return array_merge($this->defaultLayout(), [
            ['id' => 'financial_insights', 'collapsed' => true, 'minimized' => false],
            ['id' => 'weight_analytics', 'collapsed' => true, 'minimized' => false],
            ['id' => 'analytics_charts', 'collapsed' => true, 'minimized' => false],
            ['id' => 'house_status_board', 'collapsed' => true, 'minimized' => false],
        ]);
    }

    /**
     * @return list<array{id: string, collapsed: bool, minimized: bool}>
     */
    public function forUser(User $user): array
    {
        $saved = $user->dashboard_layout;

        if (! is_array($saved) || $saved === []) {
            return $this->defaultLayout();
        }

        return $this->normalize($saved);
    }

    /**
     * @param  list<array<string, mixed>>  $layout
     * @return list<array{id: string, collapsed: bool, minimized: bool}>
     */
    public function normalize(array $layout): array
    {
        $defaults = collect($this->allWidgets())->keyBy('id');
        $normalized = [];

        foreach ($layout as $item) {
            $id = $item['id'] ?? null;
            if (! is_string($id) || ! $defaults->has($id)) {
                continue;
            }
            $normalized[] = [
                'id' => $id,
                'collapsed' => (bool) ($item['collapsed'] ?? false) || (bool) ($item['minimized'] ?? false),
                'minimized' => false,
            ];
        }

        $existingIds = collect($normalized)->pluck('id');
        foreach ($this->defaultLayout() as $widget) {
            if (! $existingIds->contains($widget['id'])) {
                $normalized[] = $widget;
            }
        }

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $layout
     */
    public function save(User $user, array $layout): void
    {
        $user->update(['dashboard_layout' => $this->normalize($layout)]);
    }

    public function reset(User $user): void
    {
        $user->update(['dashboard_layout' => null]);
    }
}
