<?php

namespace Database\Seeders\Demo;

use App\Enums\InventoryCategory;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Services\InventoryStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoFeedRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $context = new DemoContext();
        $items = InventoryItem::query()->where('category', InventoryCategory::Feed)->where('name', 'like', 'DEMO%')->orderBy('name')->get();
        $stock = app(InventoryStockService::class);
        foreach (PoultryBatch::query()->where('batch_code', 'like', 'DEMO-%')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) continue;
            $end = Carbon::parse($batch->harvest_date ?? $context->now)->min($context->now);
            foreach ($context->dates(Carbon::parse($batch->arrival_date)->addDays(2), $end, 3) as $n => $date) {
                $item = $items->get(($index + $n) % $items->count());
                $quantity = round(38 + (($index * 7 + $n * 5) % 25), 2);
                $stock->stockOut($item, $quantity, $staff, "Demo feed allocation {$batch->batch_code}");
                FeedRecord::query()->create([
                    'poultry_batch_id' => $batch->id, 'inventory_item_id' => $item->id, 'quantity' => $quantity,
                    'record_date' => $date->toDateString(), 'remarks' => 'Scheduled demo feed allocation.', 'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(7, 30), 'updated_at' => $date->copy()->setTime(7, 30),
                ]);
            }
        }
    }
}
