<?php

namespace Database\Seeders\Demo;

use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use Illuminate\Database\Seeder;

class DemoNotificationsSeeder extends Seeder
{
    public function run(): void
    {
        $manager = DemoContext::manager();
        $house = PoultryHouse::query()->where('name', 'House 2')->first();
        $batch = PoultryBatch::query()->where('batch_code', 'RM-2607-H2')->first();

        $samples = [
            [$manager, NotificationType::MortalityAlert, NotificationPriority::Warning, 'Review House 2 mortality from the hot afternoon', null],
            [$manager, NotificationType::HarvestAge, NotificationPriority::Informational, 'House 2 is at harvest-planning age', null],
        ];

        foreach ($samples as $i => [$user, $type, $priority, $title, $readAt]) {
            AppNotification::query()->firstOrCreate(['user_id' => $user->id, 'title' => $title], [
                'type' => $type,
                'icon' => $type->icon(),
                'priority' => $priority,
                'message' => $title.'.',
                'poultry_house_id' => $house?->id,
                'poultry_batch_id' => $batch?->id,
                'data' => null,
                'read_at' => $readAt,
                'created_at' => now()->subDays(3 - $i),
                'updated_at' => now()->subDays(3 - $i),
            ]);
        }
    }
}
