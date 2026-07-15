<?php

namespace Database\Seeders\Demo;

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
        foreach (PoultryBatch::query()->where('batch_code', 'like', 'DEMO-G-%')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) continue;
            $week = 0;
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addWeek(), $context->now, 7) as $date) {
                $weight = round(.42 + ($week * .27) + ($index * .03), 3);
                $batch->weightRecords()->create([
                    'record_date' => $date->toDateString(), 'avg_weight_kg' => $weight,
                    'birds_weighed' => 40, 'estimated_total_kg' => round($weight * $batch->current_population, 2),
                    'weight_category' => $pricing->categoryLabel($weight), 'remarks' => 'Weekly deterministic demo sample.',
                    'recorded_by' => $staff->id, 'created_at' => $date->copy()->setTime(9, 15), 'updated_at' => $date->copy()->setTime(9, 15),
                ]);
                $week++;
            }
        }
    }
}
