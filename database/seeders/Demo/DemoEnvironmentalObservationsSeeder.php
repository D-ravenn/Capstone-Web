<?php

namespace Database\Seeders\Demo;

use App\Models\FarmObservation;
use App\Models\FarmSetting;
use App\Models\PoultryBatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoEnvironmentalObservationsSeeder extends Seeder
{
    public function run(): void
    {
        $context = new DemoContext();
        $tempMin = FarmSetting::tempMin(); $tempMax = FarmSetting::tempMax();
        $humidityMin = FarmSetting::humidityMin(); $humidityMax = FarmSetting::humidityMax();
        foreach (PoultryBatch::query()->where('batch_code', 'like', 'DEMO-%')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) continue;
            $end = Carbon::parse($batch->harvest_date ?? $context->now)->min($context->now);
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addDay(), $end, 3) as $n => $date) {
                $mode = ($n + $index) % 20;
                $temperature = $mode === 0 ? $tempMax + 1.5 : ($mode < 4 ? $tempMax - 0.4 : $tempMin + 4 + (($n + $index) % 5));
                $humidity = $mode === 0 ? $humidityMax + 4 : ($mode < 4 ? $humidityMax - 1 : $humidityMin + 18 + (($n * 3) % 15));
                FarmObservation::query()->create([
                    'poultry_batch_id' => $batch->id, 'record_date' => $date->toDateString(),
                    'observation' => $mode === 0 ? 'Environmental threshold breach logged; ventilation reviewed.' : 'Bird activity and litter condition within expected range.',
                    'environmental_conditions' => $mode === 0 ? 'Warm and humid afternoon' : 'Routine house walkthrough',
                    'temperature' => $temperature, 'humidity' => $humidity, 'remarks' => 'Deterministic demo environmental log.',
                    'recorded_by' => $staff->id, 'created_at' => $date->copy()->setTime(10, 0), 'updated_at' => $date->copy()->setTime(10, 0),
                ]);
            }
        }
    }
}
