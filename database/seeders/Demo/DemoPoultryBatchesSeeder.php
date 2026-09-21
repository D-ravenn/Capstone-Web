<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use Illuminate\Database\Seeder;

class DemoPoultryBatchesSeeder extends Seeder
{
    public function run(): void
    {
        $now = (new DemoContext())->now;
        $definitions = [
            ['RM-2607-H1', 'House 1', BatchStatus::Growing, 27, 39800, 'Cobb 500', 'Current placement in House 1.'],
            ['RM-2607-H2', 'House 2', BatchStatus::Growing, 35, 39650, 'Ross 308', 'Current placement in House 2.'],
            ['RM-2605-H1', 'House 1', BatchStatus::Harvested, 86, 39200, 'Ross 308', 'Previous cycle delivered to Vitarich.'],
            ['RM-2605-H2', 'House 2', BatchStatus::Harvested, 94, 39400, 'Cobb 500', 'Previous cycle delivered to Vitarich.'],
        ];

        foreach ($definitions as [$code, $houseName, $status, $daysAgo, $birds, $breed, $remarks]) {
            $house = PoultryHouse::query()->where('name', $houseName)->firstOrFail();
            $arrival = $now->copy()->subDays($daysAgo);
            $harvest = $status === BatchStatus::Growing ? null : $arrival->copy()->addDays(42);
            $harvestedBirds = $status === BatchStatus::Growing ? null : (int) round($birds * 0.965);
            $avgKg = $status === BatchStatus::Growing ? null : 1.86 + ($code === 'RM-2605-H2' ? 0.05 : 0);
            $price = null;
            $totalKg = $harvestedBirds && $avgKg ? round($harvestedBirds * $avgKg, 2) : null;

            $batch = PoultryBatch::query()->updateOrCreate(['batch_code' => $code], [
                'poultry_house_id' => $house->id,
                'breed' => $breed,
                'supplier' => 'Vitarich',
                'supplier_company' => 'Vitarich',
                'arrival_date' => $arrival->toDateString(),
                'expected_harvest_date' => $arrival->copy()->addDays(42)->toDateString(),
                'harvest_date' => $harvest?->toDateString(),
                'bird_count' => $birds,
                'current_population' => $status === BatchStatus::Growing ? $birds : 0,
                'birds_harvested' => $harvestedBirds,
                'avg_harvest_weight_kg' => $avgKg,
                'total_harvest_kg' => $totalKg,
                'harvest_price_per_kg' => null,
                'estimated_harvest_revenue' => null,
                'harvest_buyer' => $status === BatchStatus::Growing ? null : 'Vitarich',
                'status' => $status,
                'remarks' => $remarks,
            ]);
            $batch->flockmen()->sync($house->flockmen()->pluck('users.id'));
        }
    }
}
