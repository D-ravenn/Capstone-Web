<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Models\FarmSetting;
use App\Models\FinancialTransaction;
use App\Models\FeedRecord;
use App\Models\MedicineRecord;
use App\Models\PoultryBatch;
use App\Models\WeightRecord;
use Illuminate\Support\Carbon;

class BatchAnalyticsService
{
    public function __construct(
        private readonly WeightPricingService $weightPricing,
        private readonly WeightAnalyticsService $weightAnalytics,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forBatch(PoultryBatch $batch): array
    {
        $batch->loadMissing(['poultryHouse', 'flockmen', 'weightRecords' => fn ($q) => $q->orderBy('record_date')]);

        $mortalityCount = $batch->mortalityCount();
        $mortalityRate = $batch->mortalityRate();
        $birdsSold = $batch->birds_harvested ?? ($batch->isHarvested() ? $batch->current_population : 0);

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $feedMonth = (float) $batch->feedRecords()->whereBetween('record_date', [$monthStart, $monthEnd])->sum('quantity');
        $feedTotal = (float) $batch->feedRecords()->sum('quantity');
        $medicineMonth = (int) $batch->medicineRecords()->whereBetween('record_date', [$monthStart, $monthEnd])->count();
        $medicineTotal = (int) $batch->medicineRecords()->count();

        $feedMonthPct = $feedTotal > 0 ? min(100, round(($feedMonth / $feedTotal) * 100)) : 0;
        $medicineMonthPct = $medicineTotal > 0 ? min(100, round(($medicineMonth / $medicineTotal) * 100)) : 0;

        $latestWeight = $batch->weightRecords->last();
        $avgWeight = $latestWeight?->avg_weight_kg ?? $batch->avg_harvest_weight_kg;

        $vitarichRevenue = (float) FinancialTransaction::query()
            ->revenue()
            ->where('poultry_batch_id', $batch->id)
            ->whereIn('category', [RevenueCategory::VitarichSales->value, RevenueCategory::PoultrySales->value])
            ->sum('amount');

        $manureRevenue = (float) FinancialTransaction::query()
            ->revenue()
            ->where('poultry_batch_id', $batch->id)
            ->where('category', RevenueCategory::ManureSales->value)
            ->sum('amount');

        $estimatedHarvestRevenue = $batch->estimated_harvest_revenue
            ?? ($batch->total_harvest_kg && $batch->avg_harvest_weight_kg
                ? $this->weightPricing->estimateRevenue((float) $batch->total_harvest_kg, (float) $batch->avg_harvest_weight_kg)
                : null);

        $totalExpenses = $this->estimateBatchExpenses($batch);

        $healthStatus = $this->healthStatus($batch, $mortalityRate);

        $weightTrend = $batch->weightRecords->map(fn (WeightRecord $r) => [
            'date' => $r->record_date?->format('Y-m-d'),
            'label' => $r->record_date?->format('M j'),
            'avg_weight_kg' => round($r->avg_weight_kg, 3),
            'birds_weighed' => $r->birds_weighed,
            'estimated_total_kg' => $r->estimated_total_kg,
            'category' => $r->weight_category,
        ])->values()->all();

        $weightStats = $this->weightAnalytics->batchWeightStats($batch);
        $harvestPrediction = $this->weightAnalytics->harvestPrediction($batch);

        return [
            'batch' => $batch,
            'health_status' => $healthStatus,
            'mortality_count' => $mortalityCount,
            'mortality_rate' => $mortalityRate,
            'birds_sold' => $birdsSold,
            'avg_weight_kg' => $avgWeight,
            'total_harvest_kg' => $batch->total_harvest_kg,
            'feed_month' => round($feedMonth, 2),
            'feed_total' => round($feedTotal, 2),
            'feed_month_pct' => $feedMonthPct,
            'medicine_month' => $medicineMonth,
            'medicine_total' => $medicineTotal,
            'medicine_month_pct' => $medicineMonthPct,
            'vitarich_revenue' => round($vitarichRevenue ?: ($estimatedHarvestRevenue ?? 0), 2),
            'manure_revenue' => round($manureRevenue, 2),
            'total_expenses' => round($totalExpenses, 2),
            'estimated_profit' => round(($vitarichRevenue + $manureRevenue ?: ($estimatedHarvestRevenue ?? 0)) - $totalExpenses, 2),
            'weight_trend' => $weightTrend,
            'weight_stats' => $weightStats,
            'harvest_prediction' => $harvestPrediction,
            'performance_indicators' => $this->farmPerformanceIndicators($batch),
            'supplier_company' => $batch->supplier_company ?? 'Vitarich',
            'integrator_label' => 'Vitarich (integrator)',
            'harvest_buyer' => $batch->harvest_buyer ?? ($batch->isHarvested() ? 'Vitarich' : null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function farmPerformanceIndicators(PoultryBatch $batch): array
    {
        $from = now()->subMonths(3)->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $batches = PoultryBatch::query()->with('poultryHouse')->get();

        $ranked = $batches->map(function (PoultryBatch $b) use ($from, $to) {
            $weight = $this->weightAnalytics->batchWeightStats($b)['current_avg_kg'] ?? 0;
            $feed = (float) $b->feedRecords()->whereBetween('record_date', [$from, $to])->sum('quantity');
            $mortality = $b->mortalityCount();

            return [
                'batch_code' => $b->batch_code,
                'batch_id' => $b->id,
                'avg_weight_kg' => $weight,
                'feed' => $feed,
                'mortality' => $mortality,
            ];
        });

        return [
            'best_weight_batch' => $ranked->sortByDesc('avg_weight_kg')->first(),
            'highest_feed_batch' => $ranked->sortByDesc('feed')->first(),
            'highest_mortality_batch' => $ranked->sortByDesc('mortality')->first(),
            'current_batch_rank_weight' => $ranked->sortByDesc('avg_weight_kg')->values()->search(
                fn ($r) => $r['batch_id'] === $batch->id
            ),
        ];
    }

    private function estimateBatchExpenses(PoultryBatch $batch): float
    {
        $feedQty = (float) $batch->feedRecords()->sum('quantity');
        $medicineCount = (int) $batch->medicineRecords()->count();

        $feedUnit = (float) FarmSetting::getValue('feed_cost_per_unit', 25);
        $medicineUnit = (float) FarmSetting::getValue('medicine_cost_per_record', 50);

        return ($feedQty * $feedUnit) + ($medicineCount * $medicineUnit);
    }

    /**
     * @return array{label: string, class: string}
     */
    private function healthStatus(PoultryBatch $batch, float $mortalityRate): array
    {
        if ($batch->status === BatchStatus::Harvested) {
            return ['label' => 'Harvested', 'class' => 'badge-info'];
        }

        if ($batch->status === BatchStatus::Closed) {
            return ['label' => 'Closed', 'class' => 'badge-muted'];
        }

        $harvestDays = FarmSetting::harvestAgeDays();
        $age = $batch->ageInDays();

        if ($age >= $harvestDays - 3) {
            return ['label' => 'Harvest-ready', 'class' => 'badge-warning'];
        }

        if ($mortalityRate >= 5) {
            return ['label' => 'Critical', 'class' => 'badge-danger'];
        }

        if ($mortalityRate >= 2.5) {
            return ['label' => 'Warning', 'class' => 'badge-warning'];
        }

        return ['label' => 'Healthy', 'class' => 'badge-success'];
    }
}
