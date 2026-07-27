<?php

namespace Database\Seeders\Demo;

use App\Enums\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\InventoryStockService;
use Illuminate\Database\Seeder;

class DemoInventorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Starter Feed', InventoryCategory::Feed, 'kg', 10000, 900, 450],
            ['Grower Feed', InventoryCategory::Feed, 'kg', 14000, 1100, 550],
            ['Finisher Feed', InventoryCategory::Feed, 'bags', 2000, 220, 100],
            ['Multivitamins', InventoryCategory::Medicine, 'bottles', 500, 60, 25],
            ['Electrolytes', InventoryCategory::Medicine, 'bottles', 450, 60, 25],
            ['Antibiotic', InventoryCategory::Medicine, 'bottles', 60, 45, 20],
            ['Disinfectant', InventoryCategory::Medicine, 'liters', 350, 55, 25],
            ['Gloves', InventoryCategory::Supply, 'pieces', 600, 90, 40],
            ['PPE Coveralls', InventoryCategory::Supply, 'pieces', 240, 45, 20],
            ['Footbath Solution', InventoryCategory::Supply, 'liters', 50, 60, 25],
        ];
        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $stock = app(InventoryStockService::class);
        foreach ($items as [$name, $category, $unit, $amount, $reorder, $critical]) {
            $item = InventoryItem::query()->firstOrNew(['name' => $name]);
            $item->fill(['category' => $category, 'unit' => $unit, 'current_stock' => 0, 'reorder_level' => $reorder, 'critical_level' => $critical,
                'description' => "Farm {$category->value} inventory item.",
                'expires_at' => $category === InventoryCategory::Medicine ? now()->addMonths(5)->toDateString() : null])->save();
            $stock->stockIn($item, $amount, $manager, 'Initial opening stock');
        }
    }
}
