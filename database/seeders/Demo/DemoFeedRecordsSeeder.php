<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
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
        $starter = InventoryItem::query()->where('name', 'Starter Feed')->firstOrFail();
        $grower = InventoryItem::query()->where('name', 'Grower Feed')->firstOrFail();
        $finisher = InventoryItem::query()->where('name', 'Finisher Feed')->firstOrFail();
        $stock = app(InventoryStockService::class);

        $batches = PoultryBatch::query()
            ->where('status', BatchStatus::Growing)
            ->orderBy('batch_code')
            ->get();

        foreach ($batches as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) {
                continue;
            }
            $arrival = Carbon::parse($batch->arrival_date);
            foreach ($context->dates($arrival->copy()->addDay(), $context->now, 1) as $n => $date) {
                $age = $arrival->diffInDays($date);
                $item = $age < 14 ? $starter : ($age < 28 ? $grower : $finisher);
                $gramsPerBird = min(155, 28 + ($age * 3.4));
                $variation = 0.92 + ((($index * 11) + ($n * 7)) % 17) / 100;
                $quantity = round(max(80, $batch->bird_count * ($gramsPerBird / 1000) * $variation), 2);
                $stock->stockOut($item->fresh(), $quantity, $staff, "Feed allocation {$batch->batch_code}");
                FeedRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'inventory_item_id' => $item->id,
                    'quantity' => $quantity,
                    'record_date' => $date->toDateString(),
                    'remarks' => $age < 14 ? 'Starter ration' : ($age < 28 ? 'Grower ration' : 'Finisher ration'),
                    'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(7, 20 + ($n % 25)),
                    'updated_at' => $date->copy()->setTime(7, 20 + ($n % 25)),
                ]);
            }
        }
    }
}
