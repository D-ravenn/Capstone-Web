<?php

namespace Database\Factories;

use App\Enums\HouseStatus;
use App\Models\PoultryHouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoultryHouse>
 */
class PoultryHouseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'House '.fake()->unique()->numberBetween(1, 999),
            'capacity' => fake()->numberBetween(10000, 50000),
            'description' => fake()->optional()->sentence(),
            'status' => HouseStatus::Active,
            'archived_at' => null,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => HouseStatus::Maintenance,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
