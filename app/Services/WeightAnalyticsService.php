<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Models\FarmSetting;
use App\Models\PoultryBatch;
use App\Models\WeightRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WeightAnalyticsService
{
    public function __construct(
        private readonly WeightPricingService $weightPricing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboard(?int $houseId = null, ?int $batchId = null): array
    {
        $batches = $this->activeBatches($houseId, $batchId);

        $ranked = $batches->map(function (PoultryBatch $batch) {
            $stats = $this->batchWeightStats($batch);

            return [
                'batch_id' => $batch->id,
                'batch_code' => $batch->batch_code,
                'house' => $batch->poultryHouse?->name,
                'avg_weight_kg' => $stats['current_avg_kg'],
                'weight_gain_kg' => $stats['weight_gain_kg'],
                'estimated_harvest_kg' => $stats['estimated_harvest_kg'],
            ];
        })->filter(fn ($r) => $r['avg_weight_kg'] > 0);

        $fastest = $ranked->sortByDesc('weight_gain_kg')->first();
        $heaviest = $ranked->sortByDesc('avg_weight_kg')->first();

        return [
            'avg_batch_weight' => round((float) $ranked->avg('avg_weight_kg'), 3),
            'fastest_growing' => $fastest,
            'heaviest_batch' => $heaviest,
            'estimated_harvest_kg' => round((float) $ranked->sum('estimated_harvest_kg'), 1),
            'weekly_trend' => $this->farmWeightTrend($houseId, $batchId, 7),
            'monthly_trend' => $this->farmWeightTrend($houseId, $batchId, 30),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(?int $houseId = null, ?int $batchId = null, ?int $compareBatchId = null): array
    {
        $batches = $this->activeBatches($houseId, $batchId);
        $allBatches = PoultryBatch::query()
            ->with('poultryHouse')
            ->when($houseId, fn ($q) => $q->where('poultry_house_id', $houseId))
            ->orderByDesc('arrival_date')
            ->limit(30)
            ->get();

        $batchCards = $batches->map(fn (PoultryBatch $b) => array_merge(
            ['batch_id' => $b->id, 'batch_code' => $b->batch_code, 'house' => $b->poultryHouse?->name],
            $this->batchWeightStats($b)
        ));

        $compare = null;
        if ($compareBatchId) {
            $compareBatch = PoultryBatch::query()->with(['poultryHouse', 'weightRecords'])->find($compareBatchId);
            if ($compareBatch) {
                $compare = array_merge(
                    ['batch_code' => $compareBatch->batch_code, 'house' => $compareBatch->poultryHouse?->name],
                    $this->batchWeightStats($compareBatch)
                );
            }
        }

        $primary = $batchId ? PoultryBatch::query()->with(['poultryHouse', 'weightRecords'])->find($batchId) : $batches->first();
        $harvestEstimate = $primary ? $this->harvestPrediction($primary) : null;

        return [
            'batches' => $allBatches,
            'batch_cards' => $batchCards->values()->all(),
            'daily_trend' => $this->farmWeightTrend($houseId, $batchId, 14),
            'weekly_trend' => $this->aggregateWeeklyTrend($houseId, $batchId, 8),
            'monthly_trend' => $this->aggregateMonthlyTrend($houseId, $batchId, 6),
            'comparison' => [
                'primary' => $primary ? array_merge(
                    ['batch_code' => $primary->batch_code],
                    $this->batchWeightStats($primary)
                ) : null,
                'secondary' => $compare,
            ],
            'harvest_prediction' => $harvestEstimate,
            'filters' => ['house_id' => $houseId, 'batch_id' => $batchId, 'compare_batch_id' => $compareBatchId],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function batchWeightStats(PoultryBatch $batch): array
    {
        $batch->loadMissing(['weightRecords' => fn ($q) => $q->orderBy('record_date')]);
        $records = $batch->weightRecords;
        $latest = $records->last();
        $previous = $records->count() > 1 ? $records->slice(-2, 1)->first() : null;

        $current = $latest?->avg_weight_kg ?? $batch->avg_harvest_weight_kg;
        $prev = $previous?->avg_weight_kg;
        $gain = ($current && $prev) ? round($current - $prev, 3) : null;

        $estimatedKg = $latest?->estimated_total_kg
            ?? ($current ? round($current * $batch->current_population, 1) : null);

        return [
            'current_avg_kg' => $current ? round((float) $current, 3) : null,
            'previous_avg_kg' => $prev ? round((float) $prev, 3) : null,
            'weight_gain_kg' => $gain,
            'sample_size' => $latest?->birds_weighed,
            'total_estimated_kg' => $estimatedKg,
            'estimated_harvest_kg' => $estimatedKg,
            'record_count' => $records->count(),
            'weight_category' => $latest?->weight_category,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function harvestPrediction(PoultryBatch $batch): ?array
    {
        if ($batch->status === BatchStatus::Harvested) {
            return [
                'expected_harvest_date' => $batch->harvest_date?->format('M j, Y'),
                'expected_kilograms' => $batch->total_harvest_kg,
                'potential_revenue' => $batch->estimated_harvest_revenue,
                'note' => 'Actual harvest recorded.',
                'is_estimate' => false,
            ];
        }

        $stats = $this->batchWeightStats($batch);
        $harvestDays = FarmSetting::harvestAgeDays();
        $age = $batch->ageInDays();
        $daysRemaining = max(0, $harvestDays - $age);
        $expectedDate = now()->addDays($daysRemaining)->format('M j, Y');
        $expectedKg = $stats['estimated_harvest_kg'];
        $avgWeight = $stats['current_avg_kg'] ?? 0;
        $potentialRevenue = $expectedKg && $avgWeight
            ? $this->weightPricing->estimateRevenue((float) $expectedKg, (float) $avgWeight)
            : null;

        return [
            'expected_harvest_date' => $expectedDate,
            'expected_kilograms' => $expectedKg,
            'potential_revenue' => $potentialRevenue,
            'note' => 'Estimate based on latest weight sample and target harvest age. Not a guaranteed outcome.',
            'is_estimate' => true,
        ];
    }

    /**
     * @return Collection<int, PoultryBatch>
     */
    private function activeBatches(?int $houseId, ?int $batchId): Collection
    {
        return PoultryBatch::query()
            ->with(['poultryHouse', 'weightRecords' => fn ($q) => $q->orderBy('record_date')])
            ->where('status', BatchStatus::Growing)
            ->when($houseId, fn ($q) => $q->where('poultry_house_id', $houseId))
            ->when($batchId, fn ($q) => $q->whereKey($batchId))
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function farmWeightTrend(?int $houseId, ?int $batchId, int $days): array
    {
        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $avg = (float) WeightRecord::query()
                ->when($batchId, fn ($q) => $q->where('poultry_batch_id', $batchId))
                ->when($houseId && ! $batchId, function ($q) use ($houseId) {
                    $q->whereHas('batch', fn ($b) => $b->where('poultry_house_id', $houseId));
                })
                ->whereDate('record_date', $date)
                ->avg('avg_weight_kg');

            $trend[] = [
                'date' => $date,
                'label' => Carbon::parse($date)->format('M j'),
                'avg_weight_kg' => round($avg, 3),
            ];
        }

        return $trend;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function aggregateWeeklyTrend(?int $houseId, ?int $batchId, int $weeks): array
    {
        $series = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $start = now()->subWeeks($i)->startOfWeek();
            $end = now()->subWeeks($i)->endOfWeek();
            $avg = (float) WeightRecord::query()
                ->when($batchId, fn ($q) => $q->where('poultry_batch_id', $batchId))
                ->when($houseId && ! $batchId, fn ($q) => $q->whereHas('batch', fn ($b) => $b->where('poultry_house_id', $houseId)))
                ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
                ->avg('avg_weight_kg');

            $series[] = [
                'label' => $start->format('M j'),
                'avg_weight_kg' => round($avg, 3),
            ];
        }

        return $series;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function aggregateMonthlyTrend(?int $houseId, ?int $batchId, int $months): array
    {
        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $avg = (float) WeightRecord::query()
                ->when($batchId, fn ($q) => $q->where('poultry_batch_id', $batchId))
                ->when($houseId && ! $batchId, fn ($q) => $q->whereHas('batch', fn ($b) => $b->where('poultry_house_id', $houseId)))
                ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
                ->avg('avg_weight_kg');

            $series[] = [
                'label' => $start->format('M Y'),
                'avg_weight_kg' => round($avg, 3),
            ];
        }

        return $series;
    }
}
