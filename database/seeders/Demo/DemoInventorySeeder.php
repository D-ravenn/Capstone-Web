<?php

namespace Database\Seeders\Demo;

use App\Enums\InventoryCategory;
use App\Models\InventoryItem;
use App\Services\InventoryStockService;
use Illuminate\Database\Seeder;

class DemoInventorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Starter Feed', InventoryCategory::Feed, 'kg', 180000, 8000, 3000, null],
            ['Grower Feed', InventoryCategory::Feed, 'kg', 320000, 10000, 4000, null],
            ['Finisher Feed', InventoryCategory::Feed, 'kg', 260000, 9000, 3500, null],
            ['Multivitamins', InventoryCategory::Medicine, 'bottles', 480, 40, 15, now()->addMonths(6)->toDateString()],
            ['Electrolytes', InventoryCategory::Medicine, 'bottles', 420, 40, 15, now()->addDays(12)->toDateString()],
            ['Newcastle Vaccine', InventoryCategory::Medicine, 'vials', 90, 20, 8, now()->addMonths(4)->toDateString()],
            ['Disinfectant', InventoryCategory::Medicine, 'liters', 280, 40, 15, now()->addMonths(8)->toDateString()],
            ['Gloves', InventoryCategory::Supply, 'pieces', 520, 80, 30, null],
            ['PPE Coveralls', InventoryCategory::Supply, 'pieces', 180, 40, 15, null],
            ['Footbath Solution', InventoryCategory::Supply, 'liters', 32, 60, 25, null],
        ];
        $manager = DemoContext::manager();
        $stock = app(InventoryStockService::class);
        foreach ($items as [$name, $category, $unit, $amount, $reorder, $critical, $expires]) {
            $item = InventoryItem::query()->firstOrNew(['name' => $name]);
            $item->fill([
                'category' => $category,
                'unit' => $unit,
                'current_stock' => 0,
                'reorder_level' => $reorder,
                'critical_level' => $critical,
                'description' => "Farm {$category->value} inventory item.",
                'expires_at' => $expires,
            ])->save();
            $stock->stockIn($item, $amount, $manager, 'Opening stock for current production cycle');
        }
    }
}
