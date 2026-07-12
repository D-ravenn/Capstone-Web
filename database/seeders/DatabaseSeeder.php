<?php

namespace Database\Seeders;

use App\Enums\InventoryCategory;
use App\Enums\UserRole;
use App\Models\FarmSetting;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        FarmSetting::ensureDefaults();

        User::query()->firstOrCreate(
            ['email' => 'manager@riamelfarm.com'],
            [
                'name' => 'Rosa Mendoza',
                'password' => 'password',
                'role' => UserRole::Manager,
                'is_active' => true,
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'secretary@riamelfarm.com'],
            [
                'name' => 'Farm Secretary',
                'password' => 'password',
                'role' => UserRole::Secretary,
                'is_active' => true,
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'flockman@riamelfarm.com'],
            [
                'name' => 'Flockman One',
                'password' => 'password',
                'role' => UserRole::Flockman,
                'is_active' => true,
            ],
        );

        $this->call(DemoDataSeeder::class);
        $this->call(RealisticDemoSeeder::class);
        $this->call(WeightDemoSeeder::class);

        // Common poultry farm inventory items.
        $items = [
            ['name' => 'Chick Booster Feed', 'category' => InventoryCategory::Feed, 'unit' => 'sacks', 'current_stock' => 200, 'reorder_level' => 50],
            ['name' => 'Starter Feed', 'category' => InventoryCategory::Feed, 'unit' => 'sacks', 'current_stock' => 300, 'reorder_level' => 80],
            ['name' => 'Finisher Feed', 'category' => InventoryCategory::Feed, 'unit' => 'sacks', 'current_stock' => 250, 'reorder_level' => 80],
            ['name' => 'Multivitamins', 'category' => InventoryCategory::Medicine, 'unit' => 'bottles', 'current_stock' => 40, 'reorder_level' => 10],
            ['name' => 'Antibiotic (Amoxicillin)', 'category' => InventoryCategory::Medicine, 'unit' => 'bottles', 'current_stock' => 25, 'reorder_level' => 8],
            ['name' => 'Disinfectant', 'category' => InventoryCategory::Supply, 'unit' => 'liters', 'current_stock' => 60, 'reorder_level' => 15],
            ['name' => 'Rice Hull (Bedding)', 'category' => InventoryCategory::Supply, 'unit' => 'sacks', 'current_stock' => 100, 'reorder_level' => 30],
        ];

        foreach ($items as $item) {
            InventoryItem::query()->firstOrCreate(
                ['name' => $item['name']],
                $item,
            );
        }
    }
}
