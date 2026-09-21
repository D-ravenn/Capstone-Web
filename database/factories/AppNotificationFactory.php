<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppNotification>
 */
class AppNotificationFactory extends Factory
{
    protected $model = AppNotification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => NotificationType::System,
            'title' => fake()->sentence(3),
            'message' => fake()->sentence(),
            'data' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (AppNotification $notification) {
            $attributes = $notification->getAttributes();
            if (! array_key_exists('priority', $attributes) || $attributes['priority'] === null) {
                $type = $notification->type;
                if ($type instanceof NotificationType) {
                    $notification->priority = $type->defaultPriority();
                }
            }
        });
    }

    public function read(): static
    {
        return $this->state(fn () => ['read_at' => now()]);
    }
}
