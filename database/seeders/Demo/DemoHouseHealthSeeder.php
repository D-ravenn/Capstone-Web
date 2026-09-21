<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
use App\Enums\InventoryCategory;
use App\Models\FarmObservation;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Services\InventoryStockService;
use Illuminate\Database\Seeder;

class DemoHouseHealthSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->toDateString();
        $threshold = max(1, (int) FarmSetting::mortalityThreshold());
        $tempMid = (FarmSetting::tempMin() + FarmSetting::tempMax()) / 2;
        $humidityMid = (FarmSetting::humidityMin() + FarmSetting::humidityMax()) / 2;
        $feedItem = InventoryItem::query()
            ->where('category', InventoryCategory::Feed)
            ->orderBy('name')
            ->first();

        $plans = [
            'RM-2607-H1' => 'healthy',
            'RM-2607-H2' => 'warning',
        ];

        foreach ($plans as $code => $target) {
            $batch = PoultryBatch::query()
                ->where('batch_code', $code)
                ->where('status', BatchStatus::Growing)
                ->first();

            if ($batch === null) {
                continue;
            }

            $staff = $batch->flockmen()->first();
            if ($staff === null || $feedItem === null) {
                continue;
            }

            $removedToday = (int) MortalityRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->sum('death_count');

            MortalityRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->delete();

            if ($removedToday > 0) {
                $batch->update([
                    'current_population' => min(
                        (int) $batch->bird_count,
                        (int) $batch->current_population + $removedToday
                    ),
                ]);
                $batch->refresh();
            }

            $deathsToday = match ($target) {
                'healthy' => 0,
                'warning' => max(1, min(3, $threshold - 1)),
                default => 0,
            };

            if ($deathsToday > 0 && $deathsToday <= (int) $batch->current_population) {
                MortalityRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $today,
                    'death_count' => $deathsToday,
                    'deaths_am' => intdiv($deathsToday, 2),
                    'deaths_pm' => $deathsToday - intdiv($deathsToday, 2),
                    'cause' => 'Injury',
                    'description' => 'Same-day mortality from morning and afternoon rounds.',
                    'recorded_by' => $staff->id,
                ]);
                $batch->update([
                    'current_population' => max(0, (int) $batch->current_population - $deathsToday),
                ]);
            }

            if (! FeedRecord::query()->where('poultry_batch_id', $batch->id)->whereDate('record_date', $today)->exists()) {
                $quantity = 1850.0;
                app(InventoryStockService::class)->stockOut(
                    $feedItem->fresh(),
                    $quantity,
                    $staff,
                    "Today feed {$batch->batch_code}"
                );
                FeedRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'inventory_item_id' => $feedItem->id,
                    'quantity' => $quantity,
                    'record_date' => $today,
                    'remarks' => 'Same-day feed log.',
                    'recorded_by' => $staff->id,
                ]);
            }

            FarmObservation::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $today)
                ->delete();

            FarmObservation::query()->create([
                'poultry_batch_id' => $batch->id,
                'record_date' => $today,
                'observation' => 'Routine same-day environmental check.',
                'environmental_conditions' => 'Stable ventilation and litter moisture',
                'temperature' => round($tempMid, 1),
                'humidity' => round($humidityMid, 1),
                'remarks' => 'Within farm threshold range.',
                'recorded_by' => $staff->id,
            ]);
        }
    }
}
