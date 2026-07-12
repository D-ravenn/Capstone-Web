<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalRequest>
 */
class ApprovalRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ApprovalType::UserRegistration,
            'status' => ApprovalStatus::Pending,
            'requested_by' => User::factory()->secretary(),
            'subject_user_id' => User::factory()->flockman()->inactive(),
            'payload' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => User::factory()->manager(),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::Rejected,
            'reviewed_by' => User::factory()->manager(),
            'reviewed_at' => now(),
        ]);
    }
}
