<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoultryBatch>
 */
class PoultryBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(5000, 40000);

        return [
            'batch_code' => 'B-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'poultry_house_id' => PoultryHouse::factory(),
            'breed' => fake()->randomElement(['Cobb 500', 'Ross 308', 'Arbor Acres']),
            'supplier' => 'Vitarich',
            'supplier_company' => 'Vitarich',
            'bird_count' => $quantity,
            'current_population' => $quantity,
            'arrival_date' => now()->subDays(21)->toDateString(),
            'expected_harvest_date' => now()->addDays(20)->toDateString(),
            'status' => BatchStatus::Growing,
        ];
    }

    public function harvested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BatchStatus::Harvested,
            'harvest_date' => now()->toDateString(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BatchStatus::Closed,
        ]);
    }
}
