<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
use App\Models\PoultryBatch;
use App\Services\WeightPricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoWeightRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $context = new DemoContext();
        $pricing = app(WeightPricingService::class);
        $pricing->ensureDefaults();
        $interval = 4;

        foreach (PoultryBatch::query()->where('status', BatchStatus::Growing)->orderBy('batch_code')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) {
                continue;
            }
            $week = 1;
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addDays($interval), $context->now, $interval) as $date) {
                $weight = round(0.22 + ($week * 0.31) + ($index * 0.04) - (($week === 3 ? 0.03 : 0)), 3);
                $batch->weightRecords()->create([
                    'record_date' => $date->toDateString(),
                    'avg_weight_kg' => $weight,
                    'birds_weighed' => 50 + ($week * 2),
                    'estimated_total_kg' => round($weight * $batch->current_population, 2),
                    'weight_category' => $pricing->categoryLabel($weight),
                    'remarks' => 'Sample weighing (every 4 days).',
                    'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(9, 15),
                    'updated_at' => $date->copy()->setTime(9, 15),
                ]);
                $week++;
            }
        }
    }
}
