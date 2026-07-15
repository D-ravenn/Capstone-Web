<?php

namespace Database\Seeders\Demo;

use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoNotificationsSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $secretary = User::query()->where('email', 'secretary@riameldemo.test')->firstOrFail();
        $house = PoultryHouse::query()->where('name', 'House 2')->first();
        $batch = PoultryBatch::query()->where('batch_code', 'DEMO-G-H2')->first();
        $samples = [
            [$manager, NotificationType::CriticalStock, NotificationPriority::Critical, 'Critical stock: DEMO Finisher Feed', null],
            [$secretary, NotificationType::LowStock, NotificationPriority::Warning, 'Reorder DEMO Electrolytes', now()->subDay()],
            [$manager, NotificationType::MortalityAlert, NotificationPriority::Warning, 'Review House 2 mortality trend', null],
            [$manager, NotificationType::EnvironmentalAlert, NotificationPriority::Warning, 'Humidity reading needs review', now()->subHours(8)],
            [$secretary, NotificationType::VisitorCheckIn, NotificationPriority::Informational, 'Visitor currently checked in', now()->subHours(2)],
            [$manager, NotificationType::HarvestAge, NotificationPriority::Informational, 'Growing batch harvest planning', null],
        ];
        foreach ($samples as $i => [$user, $type, $priority, $title, $readAt]) {
            AppNotification::query()->firstOrCreate(['user_id' => $user->id, 'title' => $title], [
                'type' => $type, 'icon' => $type->icon(), 'priority' => $priority, 'message' => "Demo notification: {$title}.",
                'poultry_house_id' => $house?->id, 'poultry_batch_id' => $batch?->id, 'data' => ['demo' => true],
                'read_at' => $readAt, 'created_at' => now()->subDays(6 - $i), 'updated_at' => now()->subDays(6 - $i),
            ]);
        }
    }
}
