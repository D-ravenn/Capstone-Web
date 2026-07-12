<?php

namespace Database\Factories;

use App\Enums\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'category' => fake()->randomElement(InventoryCategory::cases()),
            'unit' => fake()->randomElement(['kg', 'sacks', 'bottles', 'liters', 'pcs']),
            'current_stock' => fake()->numberBetween(50, 500),
            'reorder_level' => 20,
        ];
    }

    public function feed(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => InventoryCategory::Feed,
            'unit' => 'sacks',
        ]);
    }

    public function medicine(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => InventoryCategory::Medicine,
            'unit' => 'bottles',
        ]);
    }

    public function supply(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => InventoryCategory::Supply,
            'unit' => 'pcs',
        ]);
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_stock' => 5,
            'reorder_level' => 20,
        ]);
    }
}
