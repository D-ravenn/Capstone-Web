<?php

namespace Database\Factories;

use App\Models\FarmObservation;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmObservation>
 */
class FarmObservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poultry_batch_id' => PoultryBatch::factory(),
            'observation' => fake()->sentence(),
            'environmental_conditions' => fake()->randomElement([
                'Normal temperature, good ventilation',
                'Hot and humid, fans running',
                'Cool morning, dry litter',
            ]),
            'remarks' => fake()->optional()->sentence(),
            'record_date' => now()->toDateString(),
            'recorded_by' => User::factory()->flockman(),
        ];
    }
}
