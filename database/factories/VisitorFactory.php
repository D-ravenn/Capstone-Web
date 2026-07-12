<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_name' => fake()->name(),
            'vehicle_info' => fake()->optional()->bothify('??-####'),
            'purpose' => fake()->randomElement(['Delivery', 'Inspection', 'Maintenance', 'Meeting']),
            'visit_date' => now()->toDateString(),
            'time_in' => now()->format('H:i:s'),
            'qr_code' => Visitor::nextQrCode(),
            'sanitation_checklist' => [
                'foot_bath_completed' => true,
                'hands_sanitized' => true,
                'protective_gear_worn' => true,
                'vehicle_disinfected' => false,
            ],
            'registered_by' => User::factory()->secretary(),
        ];
    }

    public function checkedOut(): static
    {
        return $this->state(fn () => [
            'time_out' => now()->addHour()->format('H:i:s'),
        ]);
    }
}
