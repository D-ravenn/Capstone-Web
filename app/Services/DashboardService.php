<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\AuditAction;
use App\Enums\BatchStatus;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\FarmObservation;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use App\Models\WeightRecord;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly FinanceService $financeService,
        private readonly WeightAnalyticsService $weightAnalytics,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user, array $filters = []): array
    {
        FarmSetting::ensureDefaults();
        $this->notificationService->syncOperationalAlerts();

        $month = $filters['month'] ?? null;
        $houseId = isset($filters['house_id']) ? (int) $filters['house_id'] : null;
        $batchId = isset($filters['batch_id']) ? (int) $filters['batch_id'] : null;

        if ($month) {
            $periodStart = \Illuminate\Support\Carbon::parse($month.'-01')->startOfMonth();
            $periodEnd = $periodStart->copy()->endOfMonth();
        } else {
            $periodStart = now()->subMonths(4)->startOfMonth();
            $periodEnd = now()->endOfMonth();
        }

        $batchQuery = PoultryBatch::query()->active()->with('house');
        if ($user->isFlockman()) {
            $batchIds = collect($user->accessibleBatchIds());
            $batchQuery->whereIn('id', $batchIds);
        } else {
            $batchIds = null;
        }

        if ($houseId) {
            $batchQuery->where('poultry_house_id', $houseId);
            $batchIds = $batchQuery->pluck('id');
        }

        if ($batchId) {
            $batchQuery->where('id', $batchId);
            $batchIds = collect([$batchId]);
        }

        $activeBatches = $batchQuery->get();
        $today = now()->toDateString();

        $mortalityToday = (int) MortalityRecord::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereDate('record_date', $today)
            ->sum('death_count');

        $feedToday = (float) FeedRecord::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereDate('record_date', $today)
            ->sum('quantity');

        $visitorsToday = $user->isFlockman()
            ? 0
            : Visitor::query()->whereDate('visit_date', $today)->count();

        $lowStockItems = $user->isFlockman()
            ? collect()
            : InventoryItem::query()
                ->lowStock()
                ->orderBy('name')
                ->limit(8)
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'current_stock' => $item->current_stock,
                    'unit' => $item->unit,
                    'is_critical' => $item->isCriticalStock(),
                ]);

        $houseBoard = $this->houseStatusBoard($activeBatches);
        $houseHealthChart = $this->houseHealthChart($houseBoard);
        $mortalityTrend = $this->mortalityTrend($batchIds, 7);
        $feedTrend = $this->feedTrend($batchIds, 7);
        $recentMonitoring = $this->recentMonitoring($user, $batchIds);
        $mortalityInsights = $this->mortalityInsights($batchIds, $activeBatches, $mortalityTrend);
        $alerts = $this->alerts($user, $lowStockItems, $houseBoard, $batchIds);

        $yesterday = now()->subDay()->toDateString();
        $mortalityYesterday = (int) MortalityRecord::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereDate('record_date', $yesterday)
            ->sum('death_count');

        $feedYesterday = (float) FeedRecord::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereDate('record_date', $yesterday)
            ->sum('quantity');

        $visitorsYesterday = $user->isFlockman()
            ? 0
            : Visitor::query()->whereDate('visit_date', $yesterday)->count();

        $kpiTrends = [
            'mortality' => $this->trendDelta($mortalityToday, $mortalityYesterday, true),
            'feed' => $this->trendDelta(round($feedToday, 2), round($feedYesterday, 2), false),
            'visitors' => $this->trendDelta($visitorsToday, $visitorsYesterday, false),
        ];

        $productionSummary = [
            'total_birds' => (int) $activeBatches->sum(fn ($b) => $b->current_population),
            'active_batch_count' => $activeBatches->count(),
            'mortality_today' => $mortalityToday,
            'feed_today' => round($feedToday, 2),
            'low_stock_count' => $user->isFlockman()
                ? 0
                : InventoryItem::query()->lowStock()->count(),
            'visitors_today' => $visitorsToday,
        ];

        return [
            'role' => $user->role->value,
            'generated_at' => now()->toIso8601String(),
            'active_batches' => $activeBatches->map(fn (PoultryBatch $batch) => [
                'id' => $batch->id,
                'batch_code' => $batch->batch_code,
                'house_name' => $batch->house?->name,
                'current_quantity' => $batch->current_population,
                'age_days' => $batch->ageInDays(),
            ])->values(),
            'house_status_board' => $houseBoard,
            // Shared by web + mobile pie so both count unique houses the same way.
            'house_health_chart' => $houseHealthChart,
            'mortality_today' => $mortalityToday,
            'feed_today' => round($feedToday, 2),
            'visitors_today' => $visitorsToday,
            'mortality_trend' => $mortalityTrend,
            'feed_trend' => $feedTrend,
            'kpi_trends' => $kpiTrends,
            'low_stock_items' => $lowStockItems->values(),
            'recent_monitoring' => $recentMonitoring,
            'production_summary' => $productionSummary,
            'todays_farm_summary' => $this->todaysFarmSummary(
                $user,
                $today,
                $batchIds,
                $mortalityToday,
                $feedToday,
                $visitorsToday,
                (int) ($productionSummary['low_stock_count'] ?? 0),
            ),
            'alerts' => $alerts,
            'house_status_chart' => $this->houseStatusChart(),
            'monthly_analytics' => $this->monthlyAnalytics($batchIds, $user),
            'financial_summary' => $user->isFlockman()
                ? null
                : $this->financeService->summary(
                    $periodStart->toDateString(),
                    $periodEnd->toDateString()
                ),
            'financial_trends' => $user->isFlockman()
                ? []
                : $this->financeService->monthlyTrends(5),
            'batch_insights' => $user->isFlockman()
                ? []
                : $this->batchInsights($periodStart->toDateString(), $periodEnd->toDateString(), $houseId, $batchId),
            'avg_batch_weight' => round((float) $activeBatches->avg(fn ($b) => $b->averageWeightKg() ?? 0), 3),
            'weight_analytics' => $this->weightAnalytics->dashboard($houseId, $batchId),
            'mortality_rate_avg' => $this->averageMortalityRate($activeBatches),
            'mortality_insights' => $mortalityInsights,
            'todays_tasks' => $this->todaysTasks($user, $activeBatches, $batchIds, $lowStockItems, $houseBoard),
            'farm_health' => $this->farmHealth($batchIds, $activeBatches, $mortalityTrend, $houseBoard),
            'recent_activity' => $this->recentActivity($user, $batchIds),
            'batch_population_chart' => $this->batchPopulationChart($activeBatches),
            'integrator_notice' => [
                'supplier' => 'Vitarich',
                'message' => 'Chicks supplied by Vitarich. Harvested birds are sold back to Vitarich. Chicken manure revenue is tracked separately.',
            ],
            'filters' => [
                'month' => $month ?? now()->format('Y-m'),
                'house_id' => $houseId,
                'batch_id' => $batchId,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function batchInsights(string $from, string $to, ?int $houseId, ?int $batchId): array
    {
        $batchQuery = PoultryBatch::query()->with('poultryHouse');
        if ($houseId) {
            $batchQuery->where('poultry_house_id', $houseId);
        }
        if ($batchId) {
            $batchQuery->where('id', $batchId);
        }

        $batches = $batchQuery->get();

        $rankings = $batches->map(function (PoultryBatch $batch) use ($from, $to) {
            $revenue = (float) \App\Models\FinancialTransaction::query()
                ->revenue()
                ->where('poultry_batch_id', $batch->id)
                ->inPeriod($from, $to)
                ->sum('amount');

            $feed = (float) $batch->feedRecords()->whereBetween('record_date', [$from, $to])->sum('quantity');
            $weight = $batch->averageWeightKg() ?? 0;
            $mortalityRate = $batch->mortalityRate();

            return [
                'batch_code' => $batch->batch_code,
                'batch_id' => $batch->id,
                'house' => $batch->poultryHouse?->name,
                'revenue' => round($revenue, 2),
                'feed' => round($feed, 2),
                'avg_weight_kg' => round($weight, 3),
                'mortality_rate' => $mortalityRate,
            ];
        });

        return [
            'top_revenue' => $rankings->sortByDesc('revenue')->first(),
            'top_feed' => $rankings->sortByDesc('feed')->first(),
            'top_weight' => $rankings->sortByDesc('avg_weight_kg')->first(),
            'lowest_mortality' => $rankings->where('batch_id', '>', 0)->sortBy('mortality_rate')->first(),
        ];
    }

    /**
     * @param  Collection<int, PoultryBatch>  $batches
     */
    private function averageMortalityRate(Collection $batches): float
    {
        if ($batches->isEmpty()) {
            return 0.0;
        }

        return round($batches->avg(fn (PoultryBatch $b) => $b->mortalityRate()), 2);
    }

    /**
     * @param  Collection<int, PoultryBatch>  $batches
     * @return list<array<string, mixed>>
     */
    private function houseStatusBoard(Collection $batches): array
    {
        $today = now()->toDateString();
        $threshold = FarmSetting::mortalityThreshold();

        return $batches->map(function (PoultryBatch $batch) use ($today, $threshold) {
            $mortalityToday = (int) MortalityRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->sum('death_count');

            $hasFeed = FeedRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->exists();

            $hasEnv = FarmObservation::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->exists();

            $latestEnv = FarmObservation::query()
                ->where('poultry_batch_id', $batch->id)
                ->latest('record_date')
                ->first();

            $warnings = [];
            $status = 'healthy';

            if ($mortalityToday >= $threshold) {
                $status = 'critical';
                $warnings[] = 'High mortality';
            } elseif ($mortalityToday > 0) {
                $status = 'warning';
                $warnings[] = 'Mortality recorded';
            }

            if (! $hasFeed) {
                $status = $status === 'critical' ? 'critical' : 'warning';
                $warnings[] = 'Missing feed';
            }
            if (! $hasEnv) {
                $status = $status === 'critical' ? 'critical' : 'warning';
                $warnings[] = 'Missing environmental';
            }

            if ($latestEnv?->temperature !== null) {
                if ($latestEnv->temperature > FarmSetting::tempMax() || $latestEnv->temperature < FarmSetting::tempMin()) {
                    $status = $status === 'critical' ? 'critical' : 'warning';
                    $warnings[] = 'Temp out of range';
                }
            }

            return [
                'house' => $batch->house?->name ?? '—',
                'house_id' => $batch->poultry_house_id,
                'batch_id' => $batch->id,
                'batch_code' => $batch->batch_code,
                'age_days' => $batch->ageInDays(),
                'birds_alive' => $batch->current_population,
                'avg_weight_kg' => round($batch->averageWeightKg() ?? 0, 2),
                'status' => $status,
                'status_label' => ucfirst($status),
                'warnings' => $warnings,
                'mortality_today' => $mortalityToday,
            ];
        })->values()->all();
    }

    /**
     * Aggregate board rows into unique-house health counts for the overview pie.
     * When a house has multiple growing batches, the worst status wins.
     *
     * @param  list<array<string, mixed>>  $houseBoard
     * @return array{
     *     labels: list<string>,
     *     counts: list<int>,
     *     percentages: list<float>,
     *     colors: list<string>,
     *     total: int
     * }
     */
    private function houseHealthChart(array $houseBoard): array
    {
        $rank = ['healthy' => 0, 'warning' => 1, 'critical' => 2];
        $byHouse = [];

        foreach ($houseBoard as $row) {
            $houseKey = $row['house_id'] ?? ('name:'.($row['house'] ?? 'unknown'));
            $status = strtolower((string) ($row['status'] ?? 'healthy'));
            if (! isset($rank[$status])) {
                $status = 'healthy';
            }

            if (! isset($byHouse[$houseKey]) || $rank[$status] > $rank[$byHouse[$houseKey]]) {
                $byHouse[$houseKey] = $status;
            }
        }

        $counts = ['healthy' => 0, 'warning' => 0, 'critical' => 0];
        foreach ($byHouse as $status) {
            $counts[$status]++;
        }

        $total = array_sum($counts);
        $denom = max(1, $total);

        return [
            'labels' => ['Healthy', 'Warning', 'Critical'],
            'counts' => [
                $counts['healthy'],
                $counts['warning'],
                $counts['critical'],
            ],
            'percentages' => [
                round(($counts['healthy'] / $denom) * 100, 1),
                round(($counts['warning'] / $denom) * 100, 1),
                round(($counts['critical'] / $denom) * 100, 1),
            ],
            'colors' => ['#16a34a', '#eab308', '#dc2626'],
            'total' => $total,
        ];
    }

    /**
     * @return list<array{date: string, deaths: int}>
     */
    private function mortalityTrend(?Collection $batchIds, int $days): array
    {
        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $deaths = (int) MortalityRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereDate('record_date', $date)
                ->sum('death_count');
            $trend[] = ['date' => $date, 'deaths' => $deaths];
        }

        return $trend;
    }

    /**
     * @return list<array{date: string, quantity: float}>
     */
    private function feedTrend(?Collection $batchIds, int $days): array
    {
        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $quantity = (float) FeedRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereDate('record_date', $date)
                ->sum('quantity');
            $trend[] = ['date' => $date, 'quantity' => round($quantity, 2)];
        }

        return $trend;
    }

    /**
     * @return array{direction: string, label: string, delta: float|int}
     */
    private function trendDelta(float|int $today, float|int $yesterday, bool $higherIsBad): array
    {
        $delta = $today - $yesterday;

        if ($delta == 0) {
            return ['direction' => 'neutral', 'label' => 'Same as yesterday', 'delta' => 0];
        }

        $sign = $delta > 0 ? '+' : '';
        $label = "{$sign}{$delta} vs yesterday";

        if ($higherIsBad) {
            $direction = $delta > 0 ? 'up' : 'down';
        } else {
            $direction = 'neutral';
        }

        return ['direction' => $direction, 'label' => $label, 'delta' => $delta];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentMonitoring(User $user, ?Collection $batchIds): array
    {
        $entries = collect();

        $feed = FeedRecord::query()
            ->with(['batch', 'item'])
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($r) => [
                'type' => 'feed',
                'label' => 'Feed',
                'description' => "{$r->batch->batch_code}: {$r->quantity} {$r->item->unit} {$r->item->name}",
                'record_date' => $r->record_date->toDateString(),
            ]);

        $medicine = MedicineRecord::query()
            ->with(['batch', 'item'])
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($r) => [
                'type' => 'medicine',
                'label' => 'Medicine',
                'description' => "{$r->batch->batch_code}: {$r->item->name} ({$r->purpose})",
                'record_date' => $r->record_date->toDateString(),
            ]);

        $mortality = MortalityRecord::query()
            ->with('batch')
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($r) => [
                'type' => 'mortality',
                'label' => 'Mortality',
                'description' => "{$r->batch->batch_code}: {$r->death_count} death(s) — {$r->cause}",
                'record_date' => $r->record_date->toDateString(),
            ]);

        $observations = FarmObservation::query()
            ->with('batch')
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($r) => [
                'type' => 'observation',
                'label' => 'Observation',
                'description' => "{$r->batch->batch_code}: {$r->observation}",
                'record_date' => $r->record_date->toDateString(),
            ]);

        return $entries
            ->merge($feed)
            ->merge($medicine)
            ->merge($mortality)
            ->merge($observations)
            ->sortByDesc('record_date')
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function mortalityInsights(?Collection $batchIds, Collection $activeBatches, array $mortalityTrend): array
    {
        $weeklyDeaths = (int) collect($mortalityTrend)->sum('deaths');
        $priorWeekDeaths = (int) MortalityRecord::query()
            ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereBetween('record_date', [
                now()->subDays(13)->toDateString(),
                now()->subDays(7)->toDateString(),
            ])
            ->sum('death_count');

        $delta = $weeklyDeaths - $priorWeekDeaths;
        if ($delta > 0) {
            $direction = 'up';
            $arrow = '↑';
            $label = 'Increasing';
        } elseif ($delta < 0) {
            $direction = 'down';
            $arrow = '↓';
            $label = 'Decreasing';
        } else {
            $direction = 'neutral';
            $arrow = '→';
            $label = 'Stable';
        }

        return [
            'mortality_rate' => $this->averageMortalityRate($activeBatches),
            'weekly_deaths' => $weeklyDeaths,
            'prior_week_deaths' => $priorWeekDeaths,
            'trend_direction' => $direction,
            'trend_arrow' => $arrow,
            'trend_label' => $label,
            'trend_delta' => $delta,
        ];
    }

    /**
     * @return array<string, int|float|string>
     */
    private function todaysFarmSummary(
        User $user,
        string $today,
        ?Collection $batchIds,
        int $mortalityToday,
        float $feedToday,
        int $visitorsToday,
        int $inventoryAlerts,
    ): array {
        $medicineRecordsToday = (int) MedicineRecord::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereDate('record_date', $today)
            ->count();

        return [
            'mortality_birds' => $mortalityToday,
            'feed_consumed' => round($feedToday, 1),
            'feed_unit' => 'kg',
            'medicine_records' => $medicineRecordsToday,
            'visitors_checked_in' => $visitorsToday,
            'inventory_alerts' => $inventoryAlerts,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lowStockItems
     * @param  list<array<string, mixed>>  $houseBoard
     * @return list<array<string, mixed>>
     */
    private function todaysTasks(
        User $user,
        Collection $activeBatches,
        ?Collection $batchIds,
        Collection $lowStockItems,
        array $houseBoard,
    ): array {
        $tasks = [];
        $today = now()->toDateString();
        $feedReminderTime = '8:00 AM';

        $mortalityTaskCount = 0;

        foreach ($houseBoard as $row) {
            if (in_array('Missing feed', $row['warnings'] ?? [], true)) {
                $tasks[] = [
                    'type' => 'feed',
                    'priority' => 'warning',
                    'label' => "Feed batch {$row['batch_code']} ({$feedReminderTime})",
                    'url' => route('web.feed-records.create'),
                ];
            }

            if ($mortalityTaskCount < 2
                && ($row['mortality_today'] ?? 0) === 0
                && in_array($row['status'], ['warning', 'critical'], true)) {
                $tasks[] = [
                    'type' => 'mortality',
                    'priority' => 'warning',
                    'label' => "Record mortality for {$row['house']}",
                    'url' => route('web.mortality.create'),
                ];
                $mortalityTaskCount++;
            }
        }

        $harvestAge = FarmSetting::harvestAgeDays();
        foreach ($activeBatches as $batch) {
            $recentMedicine = MedicineRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', '>=', now()->subDays(7))
                ->exists();

            if (! $recentMedicine && $batch->ageInDays() >= 3) {
                $tasks[] = [
                    'type' => 'medicine',
                    'priority' => 'informational',
                    'label' => "Administer vaccine for batch {$batch->batch_code}",
                    'url' => route('web.medicine-records.create'),
                ];
            }

            if ($batch->ageInDays() >= max(1, $harvestAge - 3) && $batch->ageInDays() < $harvestAge) {
                $tasks[] = [
                    'type' => 'harvest',
                    'priority' => 'warning',
                    'label' => "Batch {$batch->batch_code} nearing harvest date",
                    'url' => route('web.poultry-batches.show', $batch),
                ];
            }
        }

        if (! $user->isFlockman() && $lowStockItems->isNotEmpty()) {
            $tasks[] = [
                'type' => 'inventory',
                'priority' => ($lowStockItems->first()['is_critical'] ?? false) ? 'critical' : 'warning',
                'label' => 'Inventory restock needed',
                'url' => route('web.inventory.index', ['low_stock' => 1]),
            ];
        }

        $aiAlert = MortalityAnalysis::query()
            ->whereHas('mortalityRecord', function ($query) use ($batchIds) {
                if ($batchIds !== null) {
                    $query->whereIn('poultry_batch_id', $batchIds);
                }
            })
            ->whereIn('risk_level', ['high', 'critical', 'moderate'])
            ->whereDate('created_at', '>=', now()->subDays(7))
            ->latest()
            ->first();

        if ($aiAlert !== null) {
            $tasks[] = [
                'type' => 'ai_advisory',
                'priority' => in_array($aiAlert->risk_level, ['high', 'critical'], true) ? 'critical' : 'warning',
                'label' => 'Review AI mortality alert',
                'url' => route('web.mortality.show', $aiAlert->mortality_record_id),
                'mortality_record_id' => $aiAlert->mortality_record_id,
            ];
        }

        if ($user->isManager()) {
            $pendingApprovals = ApprovalRequest::query()
                ->where('status', ApprovalStatus::Pending)
                ->count();

            if ($pendingApprovals > 0) {
                $tasks[] = [
                    'type' => 'approval',
                    'priority' => 'warning',
                    'label' => "Review {$pendingApprovals} pending approval request(s)",
                    'url' => route('web.users.index'),
                ];
            }
        }

        $priorityOrder = ['critical' => 0, 'warning' => 1, 'informational' => 2];

        return collect($tasks)
            ->unique('label')
            ->sortBy(fn (array $task) => $priorityOrder[$task['priority']] ?? 3)
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * @param  list<array{date: string, deaths: int}>  $mortalityTrend
     * @param  list<array<string, mixed>>  $houseBoard
     * @return array<string, mixed>
     */
    private function farmHealth(
        ?Collection $batchIds,
        Collection $activeBatches,
        array $mortalityTrend,
        array $houseBoard,
    ): array {
        $last7DaysDeaths = (int) collect($mortalityTrend)->sum('deaths');
        $prior7Deaths = (int) MortalityRecord::query()
            ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->whereBetween('record_date', [
                now()->subDays(13)->toDateString(),
                now()->subDays(7)->toDateString(),
            ])
            ->sum('death_count');

        if ($last7DaysDeaths > $prior7Deaths) {
            $trend = 'Increasing';
            $trendKey = 'increasing';
        } elseif ($last7DaysDeaths < $prior7Deaths) {
            $trend = 'Decreasing';
            $trendKey = 'decreasing';
        } else {
            $trend = 'Stable';
            $trendKey = 'stable';
        }

        $avgRate = $this->averageMortalityRate($activeBatches);
        $criticalHouses = collect($houseBoard)->where('status', 'critical')->count();

        if ($avgRate >= 5 || $last7DaysDeaths >= 20 || $criticalHouses >= 2) {
            $risk = 'High';
            $riskKey = 'high';
        } elseif ($avgRate >= 2.5 || $last7DaysDeaths >= 8 || $trendKey === 'increasing' || $criticalHouses >= 1) {
            $risk = 'Medium';
            $riskKey = 'medium';
        } else {
            $risk = 'Low';
            $riskKey = 'low';
        }

        $latestAnalysis = MortalityAnalysis::query()
            ->with('mortalityRecord.batch.house')
            ->whereHas('mortalityRecord', function ($query) use ($batchIds) {
                if ($batchIds !== null) {
                    $query->whereIn('poultry_batch_id', $batchIds);
                }
            })
            ->latest()
            ->first();

        $advisory = $this->buildFarmAdvisory($houseBoard, $trendKey, $latestAnalysis);

        return [
            'mortality_risk' => $risk,
            'mortality_risk_key' => $riskKey,
            'trend' => $trend,
            'trend_key' => $trendKey,
            'last_7_days_deaths' => $last7DaysDeaths,
            'ai_advisory' => $advisory,
            'latest_analysis_id' => $latestAnalysis?->id,
            'latest_analysis_record_id' => $latestAnalysis?->mortality_record_id,
            'disclaimer' => MortalityAnalysis::DISCLAIMER,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $houseBoard
     */
    private function buildFarmAdvisory(array $houseBoard, string $trendKey, ?MortalityAnalysis $latestAnalysis): string
    {
        if ($latestAnalysis !== null) {
            $batch = $latestAnalysis->mortalityRecord?->batch;
            $house = $batch?->house?->name ?? 'the affected house';
            $recommendation = strtok($latestAnalysis->recommendations, "\n") ?: $latestAnalysis->recommendations;

            return "Monitor {$house} due to {$latestAnalysis->trend_indicator} mortality trend. {$recommendation}";
        }

        $watchHouse = collect($houseBoard)
            ->filter(fn (array $row) => in_array($row['status'], ['critical', 'warning'], true))
            ->sortByDesc('mortality_today')
            ->first();

        if ($watchHouse !== null) {
            $warnings = implode(', ', array_map('strtolower', $watchHouse['warnings'] ?? []));

            return "Monitor {$watchHouse['house']} ({$watchHouse['batch_code']}) due to {$warnings}.";
        }

        if ($trendKey === 'increasing') {
            return 'Mortality is trending upward across active batches. Increase monitoring and review ventilation.';
        }

        if ($trendKey === 'decreasing') {
            return 'Mortality is improving. Continue current biosecurity and feeding routines.';
        }

        return 'Mortality levels are stable. Maintain routine monitoring and record keeping.';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentActivity(User $user, ?Collection $batchIds): array
    {
        $entries = collect();

        $feed = FeedRecord::query()
            ->with(['batch', 'recorder'])
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(4)
            ->get()
            ->map(fn (FeedRecord $record) => [
                'type' => 'feed',
                'description' => ($record->recorder?->name ?? 'Staff').' recorded feed usage for '.$record->batch?->batch_code.'.',
                'occurred_at' => $record->created_at?->toIso8601String() ?? $record->record_date->toIso8601String(),
            ]);

        $medicine = MedicineRecord::query()
            ->with(['batch', 'recorder', 'item'])
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn (MedicineRecord $record) => [
                'type' => 'medicine',
                'description' => ($record->recorder?->name ?? 'Staff').' administered '.$record->item?->name.' to '.$record->batch?->batch_code.'.',
                'occurred_at' => $record->created_at?->toIso8601String() ?? $record->record_date->toIso8601String(),
            ]);

        $mortality = MortalityRecord::query()
            ->with(['batch', 'recorder'])
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->latest('record_date')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn (MortalityRecord $record) => [
                'type' => 'mortality',
                'description' => ($record->recorder?->name ?? 'Staff').' recorded '.$record->death_count.' mortality for '.$record->batch?->batch_code.'.',
                'occurred_at' => $record->created_at?->toIso8601String() ?? $record->record_date->toIso8601String(),
            ]);

        $harvests = PoultryBatch::query()
            ->when($user->isFlockman(), fn ($q) => $q->whereIn('id', $batchIds))
            ->where('status', BatchStatus::Harvested)
            ->whereDate('harvest_date', '>=', now()->subDays(14))
            ->latest('harvest_date')
            ->limit(3)
            ->get()
            ->map(fn (PoultryBatch $batch) => [
                'type' => 'harvest',
                'description' => "Batch {$batch->batch_code} harvested.",
                'occurred_at' => $batch->harvest_date?->endOfDay()->toIso8601String() ?? now()->toIso8601String(),
            ]);

        $auditLogs = AuditLog::query()
            ->with('user')
            ->when($user->isFlockman(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (AuditLog $log) => [
                'type' => 'audit',
                'description' => $this->formatAuditDescription($log),
                'occurred_at' => $log->created_at?->toIso8601String(),
            ]);

        return $entries
            ->merge($feed)
            ->merge($medicine)
            ->merge($mortality)
            ->merge($harvests)
            ->merge($auditLogs)
            ->filter(fn (array $entry) => ! empty($entry['occurred_at']))
            ->sortByDesc('occurred_at')
            ->take(10)
            ->values()
            ->all();
    }

    private function formatAuditDescription(AuditLog $log): string
    {
        $actor = $log->user?->name ?? 'System';

        return match ($log->action) {
            AuditAction::Harvest => "{$actor} completed a batch harvest.",
            AuditAction::StockAdjustment => "{$actor} adjusted inventory stock.",
            AuditAction::Approve => "{$actor} approved a pending request.",
            AuditAction::Reject => "{$actor} rejected a pending request.",
            AuditAction::Create => "{$actor} created a new record.",
            AuditAction::Update => "{$actor} updated a record.",
            AuditAction::QrScan => "{$actor} scanned a visitor QR code.",
            default => "{$actor} performed a {$log->action->value} action.",
        };
    }

    /**
     * @param  Collection<int, PoultryBatch>  $batches
     * @return array<string, mixed>
     */
    private function batchPopulationChart(Collection $batches): array
    {
        $rows = $batches
            ->sortByDesc('current_population')
            ->take(8)
            ->values();

        return [
            'labels' => $rows->map(fn (PoultryBatch $batch) => $batch->batch_code)->all(),
            'populations' => $rows->map(fn (PoultryBatch $batch) => $batch->current_population)->all(),
            'houses' => $rows->map(fn (PoultryBatch $batch) => $batch->house?->name ?? '—')->all(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lowStockItems
     * @param  list<array<string, mixed>>  $houseBoard
     * @return list<array<string, mixed>>
     */
    private function alerts(User $user, Collection $lowStockItems, array $houseBoard, ?Collection $batchIds): array
    {
        $alerts = [];

        if ($user->isManager()) {
            $pendingApprovals = ApprovalRequest::query()
                ->where('status', ApprovalStatus::Pending)
                ->count();

            if ($pendingApprovals > 0) {
                $alerts[] = [
                    'type' => 'approval',
                    'priority' => 'warning',
                    'message' => "$pendingApprovals approval request(s) pending review.",
                ];
            }
        }

        if ($user->isFlockman() && $batchIds !== null) {
            foreach ($houseBoard as $row) {
                if (in_array('Missing feed', $row['warnings'] ?? [], true)) {
                    $alerts[] = [
                        'type' => 'batch_reminder',
                        'priority' => 'warning',
                        'message' => "Please record today's feed for batch {$row['batch_code']}.",
                    ];
                }
            }
        }

        foreach ($lowStockItems as $item) {
            $alerts[] = [
                'type' => 'low_stock',
                'priority' => ($item['is_critical'] ?? false) ? 'critical' : 'warning',
                'message' => "{$item['name']} is low ({$item['current_stock']} {$item['unit']} left).",
            ];
        }

        return $alerts;
    }

    /**
     * @return array<string, mixed>
     */
    private function houseStatusChart(): array
    {
        $houses = PoultryHouse::query()
            ->with(['batches' => fn ($q) => $q->where('status', BatchStatus::Growing)])
            ->get();

        $counts = [
            'occupied' => 0,
            'empty' => 0,
            'maintenance' => 0,
            'archived' => 0,
        ];

        foreach ($houses as $house) {
            $status = $house->displayStatus();
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        $total = array_sum($counts) ?: 1;

        return [
            'labels' => ['Occupied', 'Empty', 'Maintenance', 'Archived'],
            'counts' => [
                $counts['occupied'],
                $counts['empty'],
                $counts['maintenance'],
                $counts['archived'],
            ],
            'colors' => ['#2e7d32', '#b0bec5', '#ef6c00', '#78909c'],
            'total' => array_sum($counts),
            'percentages' => [
                round(($counts['occupied'] / $total) * 100, 1),
                round(($counts['empty'] / $total) * 100, 1),
                round(($counts['maintenance'] / $total) * 100, 1),
                round(($counts['archived'] / $total) * 100, 1),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function monthlyAnalytics(?Collection $batchIds, User $user): array
    {
        $series = [];

        for ($i = 11; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();

            $feed = (float) FeedRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('quantity');

            $mortality = (int) MortalityRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('death_count');

            $visitors = $user->isFlockman()
                ? 0
                : Visitor::query()
                    ->whereBetween('visit_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->count();

            $medicine = (int) MedicineRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->count();

            $weightAvg = (float) WeightRecord::query()
                ->when($batchIds !== null, fn ($q) => $q->whereIn('poultry_batch_id', $batchIds))
                ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->avg('avg_weight_kg');

            $series[] = [
                'month' => $monthStart->format('M'),
                'year' => $monthStart->format('Y'),
                'label' => $monthStart->format('M Y'),
                'feed' => round($feed, 1),
                'mortality' => $mortality,
                'visitors' => $visitors,
                'medicine' => $medicine,
                'avg_weight' => round($weightAvg, 3),
            ];
        }

        return $series;
    }
}
