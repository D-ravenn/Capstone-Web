<?php

namespace Database\Seeders\Demo;

use App\Enums\HouseStatus;
use App\Models\PoultryHouse;
use Illuminate\Database\Seeder;

class DemoPoultryHousesSeeder extends Seeder
{
    public function run(): void
    {
        $flockmen = DemoContext::flockmen();
        $definitions = [
            ['House 1', 40000, HouseStatus::Active, [0, 1, 2], 'Production house — currently occupied with a growing batch.'],
            ['House 2', 40000, HouseStatus::Active, [3, 4, 5], 'Production house — currently occupied with a growing batch.'],
            ['House 3', 40000, HouseStatus::Active, [6, 7], 'EMPTY — cleaned and available for the next placement. No active batch.'],
            ['House 4', 40000, HouseStatus::Maintenance, [8, 9, 10], 'Maintenance — temporarily closed for curtain and drinker repairs.'],
        ];

        foreach ($definitions as [$name, $capacity, $status, $staffIndexes, $description]) {
            $house = PoultryHouse::query()->updateOrCreate(
                ['name' => $name],
                [
                    'capacity' => $capacity,
                    'status' => $status,
                    'description' => $description,
                    'image_path' => \Database\Seeders\Support\DemoImageFactory::storeHouseImage($name),
                    'archived_at' => null,
                ],
            );

            $ids = collect($staffIndexes)
                ->map(function (int $index) use ($flockmen) {
                    if ($flockmen->isEmpty()) {
                        return null;
                    }

                    return $flockmen[$index % $flockmen->count()]->id;
                })
                ->filter()
                ->unique()
                ->values()
                ->all();

            $house->flockmen()->sync($ids);
        }
    }
}
