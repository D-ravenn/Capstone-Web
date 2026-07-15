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
            ['DEMO-G-H1', 'House 1', BatchStatus::Growing, 18, 10500, 'Cobb 500'],
            ['DEMO-G-H2', 'House 2', BatchStatus::Growing, 27, 11600, 'Ross 308'],
            ['DEMO-G-H3', 'House 3', BatchStatus::Growing, 11, 8900, 'Cobb 500'],
            ['DEMO-H-01', 'House 1', BatchStatus::Harvested, 235, 9800, 'Ross 308'],
            ['DEMO-H-02', 'House 2', BatchStatus::Harvested, 190, 11200, 'Cobb 500'],
            ['DEMO-H-03', 'House 3', BatchStatus::Harvested, 145, 10100, 'Ross 308'],
            ['DEMO-H-04', 'House 4', BatchStatus::Harvested, 100, 9400, 'Cobb 500'],
            ['DEMO-C-01', 'House 5', BatchStatus::Closed, 210, 8200, 'Ross 308'],
        ];

        foreach ($definitions as [$code, $houseName, $status, $daysAgo, $birds, $breed]) {
            $house = PoultryHouse::query()->where('name', $houseName)->firstOrFail();
            $arrival = $now->copy()->subDays($daysAgo);
            $harvest = $status === BatchStatus::Growing ? null : $arrival->copy()->addDays(42);
            $batch = PoultryBatch::query()->updateOrCreate(['batch_code' => $code], [
                'poultry_house_id' => $house->id, 'breed' => $breed, 'supplier' => 'Vitarich',
                'supplier_company' => 'Vitarich', 'arrival_date' => $arrival->toDateString(),
                'expected_harvest_date' => $arrival->copy()->addDays(42)->toDateString(),
                'harvest_date' => $harvest?->toDateString(), 'bird_count' => $birds,
                'current_population' => $birds, 'birds_harvested' => $status === BatchStatus::Growing ? null : $birds,
                'avg_harvest_weight_kg' => $status === BatchStatus::Growing ? null : 1.92,
                'total_harvest_kg' => $status === BatchStatus::Growing ? null : round($birds * 1.92, 2),
                'harvest_price_per_kg' => $status === BatchStatus::Growing ? null : 118,
                'estimated_harvest_revenue' => $status === BatchStatus::Growing ? null : round($birds * 1.92 * 118, 2),
                'harvest_buyer' => $status === BatchStatus::Growing ? null : 'Vitarich',
                'status' => $status, 'remarks' => $status === BatchStatus::Closed ? 'Closed demonstration cycle after reconciliation.' : 'Riamel demo production cycle.',
            ]);
            $ids = $house->flockmen()->pluck('users.id');
            $batch->flockmen()->sync($ids);
        }
    }
}
