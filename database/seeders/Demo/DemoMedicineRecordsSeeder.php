<?php

namespace Database\Seeders\Demo;

use App\Enums\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\PoultryBatch;
use App\Services\InventoryStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoMedicineRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $context = new DemoContext();
        $items = InventoryItem::query()->where('category', InventoryCategory::Medicine)->where('name', 'like', 'DEMO%')->orderBy('name')->get();
        $stock = app(InventoryStockService::class);
        foreach (PoultryBatch::query()->where('batch_code', 'like', 'DEMO-%')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) continue;
            $end = Carbon::parse($batch->harvest_date ?? $context->now)->min($context->now);
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addDays(5), $end, 9) as $n => $date) {
                $item = $items->get(($index + $n) % $items->count());
                $quantity = (float) (2 + (($index + $n) % 3));
                $stock->stockOut($item, $quantity, $staff, "Demo medicine administration {$batch->batch_code}");
                MedicineRecord::query()->create([
                    'poultry_batch_id' => $batch->id, 'inventory_item_id' => $item->id, 'quantity' => $quantity,
                    'dosage' => '1 ml per liter of drinking water', 'purpose' => ['Vitamin support', 'Electrolyte support', 'Biosecurity support'][$n % 3],
                    'record_date' => $date->toDateString(), 'remarks' => 'Scheduled demonstration administration.', 'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(14, 15), 'updated_at' => $date->copy()->setTime(14, 15),
                ]);
            }
        }
    }
}
