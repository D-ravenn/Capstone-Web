<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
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
        $stock = app(InventoryStockService::class);
        $schedule = [
            [5, 'Newcastle Vaccine', 2, '1 dose per bird (water)', 'Vitarich vaccination guideline — ND'],
            [8, 'Multivitamins', 6, '1 ml per liter of drinking water', 'Vitamin support after placement'],
            [12, 'Electrolytes', 5, '1 g per liter of drinking water', 'Heat-stress electrolyte support'],
            [19, 'Multivitamins', 7, '1 ml per liter of drinking water', 'Scheduled vitamin support'],
            [26, 'Electrolytes', 4, '1 g per liter of drinking water', 'Electrolyte support during warmer days'],
        ];

        foreach (PoultryBatch::query()->where('status', BatchStatus::Growing)->orderBy('batch_code')->get() as $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) {
                continue;
            }
            $arrival = Carbon::parse($batch->arrival_date);
            foreach ($schedule as [$offset, $itemName, $quantity, $dosage, $purpose]) {
                $date = $arrival->copy()->addDays($offset);
                if ($date->gt($context->now)) {
                    continue;
                }
                $item = InventoryItem::query()
                    ->where('category', InventoryCategory::Medicine)
                    ->where('name', $itemName)
                    ->firstOrFail();
                $stock->stockOut($item->fresh(), (float) $quantity, $staff, "Medicine administration {$batch->batch_code}");
                MedicineRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'inventory_item_id' => $item->id,
                    'quantity' => $quantity,
                    'dosage' => $dosage,
                    'purpose' => $purpose,
                    'record_date' => $date->toDateString(),
                    'remarks' => 'Logged according to integrator guidance. Advisory farm record only.',
                    'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(14, 10),
                    'updated_at' => $date->copy()->setTime(14, 10),
                ]);
            }
        }
    }
}
