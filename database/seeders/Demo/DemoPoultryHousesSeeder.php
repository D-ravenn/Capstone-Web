<?php

namespace Database\Seeders\Demo;

use App\Enums\HouseStatus;
use App\Models\PoultryHouse;
use App\Models\User;
use Database\Seeders\Support\DemoImageFactory;
use Illuminate\Database\Seeder;

class DemoPoultryHousesSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['House 1', 25000, HouseStatus::Active, [1, 2, 3]],
            ['House 2', 30000, HouseStatus::Active, [4, 5, 6]],
            ['House 3', 28000, HouseStatus::Active, [7, 8, 9]],
            ['House 4', 32000, HouseStatus::Active, [10, 11]],
            ['House 5', 20000, HouseStatus::Maintenance, []],
        ];

        $emails = collect(range(1, 11))
            ->map(fn (int $i) => sprintf('flockman%02d@riameldemo.test', $i))
            ->all();

        $flockmen = User::query()
            ->whereIn('email', $emails)
            ->orderBy('email')
            ->get()
            ->values();

        foreach ($definitions as [$name, $capacity, $status, $staffIndexes]) {
            $house = PoultryHouse::query()->updateOrCreate(
                ['name' => $name],
                [
                    'capacity' => $capacity,
                    'status' => $status,
                    'description' => "Deterministic demonstration {$name} for operational reporting.",
                    'image_path' => DemoImageFactory::storeHouseImage($name),
                    'archived_at' => null,
                ],
            );

            $ids = collect($staffIndexes)
                ->map(fn (int $index) => $flockmen[$index - 1]->id)
                ->all();

            $house->flockmen()->sync($ids);
        }
    }
}
