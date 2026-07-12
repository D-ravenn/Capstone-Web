<?php

namespace Database\Factories;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedRecord>
 */
class FeedRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'inventory_item_id' => InventoryItem::factory()->feed(),
            'quantity' => fake()->numberBetween(5, 50),
            'record_date' => now()->toDateString(),
            'recorded_by' => User::factory()->flockman(),
        ];
    }
}
