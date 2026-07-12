<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicineRecord>
 */
class MedicineRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'inventory_item_id' => InventoryItem::factory()->medicine(),
            'quantity' => fake()->numberBetween(1, 5),
            'dosage' => '5 ml per liter of drinking water',
            'purpose' => fake()->randomElement(['Vaccination', 'Vitamins', 'Treatment']),
            'record_date' => now()->toDateString(),
            'recorded_by' => User::factory()->flockman(),
        ];
    }
}
