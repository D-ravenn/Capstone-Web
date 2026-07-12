<?php

namespace Database\Factories;

use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MortalityRecord>
 */
class MortalityRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'death_count' => fake()->numberBetween(1, 10),
            'cause' => fake()->randomElement([
                'Heat stress',
                'Respiratory infection',
                'Unknown',
                'Injury',
            ]),
            'description' => fake()->optional()->sentence(),
            'record_date' => now()->toDateString(),
            'recorded_by' => User::factory()->flockman(),
        ];
    }
}
