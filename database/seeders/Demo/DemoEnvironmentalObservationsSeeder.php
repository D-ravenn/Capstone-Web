<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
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
        $tempMin = FarmSetting::tempMin();
        $tempMax = FarmSetting::tempMax();
        $humidityMin = FarmSetting::humidityMin();
        $humidityMax = FarmSetting::humidityMax();

        foreach (PoultryBatch::query()->where('status', BatchStatus::Growing)->orderBy('batch_code')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) {
                continue;
            }
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addDay(), $context->now, 1) as $n => $date) {
                $hotAfternoon = $index === 1 && $n % 11 === 7;
                $temperature = $hotAfternoon
                    ? $tempMax + 1.2
                    : round($tempMin + 6 + (($n + $index) % 6) * 0.8, 1);
                $humidity = $hotAfternoon
                    ? $humidityMax + 3
                    : round($humidityMin + 16 + (($n * 2) % 12), 1);
                FarmObservation::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date->toDateString(),
                    'observation' => $hotAfternoon
                        ? 'Birds panting near the far curtain; extra fans switched on.'
                        : 'Bird activity, water lines, and litter looked normal during walkthrough.',
                    'environmental_conditions' => $hotAfternoon ? 'Warm humid afternoon' : 'Routine house walkthrough',
                    'temperature' => $temperature,
                    'humidity' => $humidity,
                    'remarks' => $hotAfternoon ? 'Logged for monitoring; not a diagnosis.' : 'Scheduled environmental log.',
                    'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(10, 5 + ($n % 20)),
                    'updated_at' => $date->copy()->setTime(10, 5 + ($n % 20)),
                ]);
            }
        }
    }
}
