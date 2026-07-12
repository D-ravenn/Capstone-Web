<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\HouseStatus;
use App\Enums\InventoryCategory;
use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\FarmObservation;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use App\Services\MortalityImageService;
use Database\Seeders\Support\DemoImageFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    private const FLAG = 'demo_dataset_v2_seeded';

    public function run(): void
    {
        if (FarmSetting::getValue(self::FLAG) === '1') {
            $this->command?->warn('Demo dataset already seeded. Delete farm_settings key "'.self::FLAG.'" to re-run.');

            return;
        }

        $manager = User::query()->where('email', 'manager@riamelfarm.com')->first();
        $secretary = User::query()->where('email', 'secretary@riamelfarm.com')->first();
        $flockmanOne = User::query()->where('email', 'flockman@riamelfarm.com')->first();

        if (! $manager || ! $secretary || ! $flockmanOne) {
            $this->command?->error('Run DatabaseSeeder first to create base users.');

            return;
        }

        $flockmanTwo = User::query()->firstOrCreate(
            ['email' => 'flockman2@riamelfarm.com'],
            [
                'name' => 'Flockman Two',
                'password' => 'password',
                'role' => UserRole::Flockman,
                'is_active' => true,
            ],
        );

        $flockmanThree = User::query()->firstOrCreate(
            ['email' => 'flockman3@riamelfarm.com'],
            [
                'name' => 'Flockman Three',
                'password' => 'password',
                'role' => UserRole::Flockman,
                'is_active' => true,
            ],
        );

        $flockmen = collect([$flockmanOne, $flockmanTwo, $flockmanThree])->filter();

        $houses = $this->seedHouses();
        $batches = $this->seedBatches($houses, $flockmen);
        $this->seedInventory();
        $feedItem = InventoryItem::query()->where('name', 'Starter Feed')->first();
        $medicineItem = InventoryItem::query()->where('name', 'Multivitamins')->first();

        if ($feedItem && $medicineItem) {
            $this->seedFeedRecords($batches, $feedItem, $flockmen);
            $this->seedMedicineRecords($batches, $medicineItem, $flockmen);
        }

        $this->seedMortalityRecords($batches, $flockmen);
        $this->seedObservations($batches, $flockmen);
        $this->seedVisitors($secretary);
        $this->seedNotifications($manager, $houses, $batches);

        FarmSetting::setValue(self::FLAG, '1');
        $this->command?->info('Demo dataset seeded successfully.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, PoultryHouse>
     */
    private function seedHouses()
    {
        $definitions = [
            ['name' => 'House 1', 'capacity' => 40000, 'status' => HouseStatus::Active],
            ['name' => 'House 2', 'capacity' => 38000, 'status' => HouseStatus::Active],
            ['name' => 'House 3', 'capacity' => 35000, 'status' => HouseStatus::Active],
            ['name' => 'House 4', 'capacity' => 32000, 'status' => HouseStatus::Active],
            ['name' => 'House 5', 'capacity' => 28000, 'status' => HouseStatus::Maintenance],
            ['name' => 'Brooder Unit A', 'capacity' => 15000, 'status' => HouseStatus::Active, 'archived' => true],
        ];

        return collect($definitions)->map(function (array $def) {
            $house = PoultryHouse::query()->create([
                'name' => $def['name'],
                'capacity' => $def['capacity'],
                'status' => $def['status'],
                'description' => 'Demo poultry house for Riamel farm operations.',
                'image_path' => DemoImageFactory::storeHouseImage($def['name']),
            ]);

            if ($def['archived'] ?? false) {
                $house->update(['archived_at' => now()->subMonths(2)]);
            }

            return $house->fresh();
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryHouse>  $houses
     * @param  \Illuminate\Support\Collection<int, User>  $flockmen
     * @return \Illuminate\Support\Collection<int, PoultryBatch>
     */
    private function seedBatches($houses, $flockmen)
    {
        $activeHouses = $houses->filter(fn (PoultryHouse $h) => ! $h->isArchived() && $h->status === HouseStatus::Active);

        $definitions = [
            ['house' => 'House 1', 'status' => BatchStatus::Growing, 'arrival_days_ago' => 18, 'bird_count' => 36000, 'mortality' => 210, 'breed' => 'Cobb 500'],
            ['house' => 'House 2', 'status' => BatchStatus::Growing, 'arrival_days_ago' => 28, 'bird_count' => 34000, 'mortality' => 380, 'breed' => 'Ross 308'],
            ['house' => 'House 3', 'status' => BatchStatus::Growing, 'arrival_days_ago' => 42, 'bird_count' => 32000, 'mortality' => 520, 'breed' => 'Arbor Acres'],
            ['house' => 'House 4', 'status' => BatchStatus::Growing, 'arrival_days_ago' => 12, 'bird_count' => 30000, 'mortality' => 95, 'breed' => 'Cobb 500'],
            ['house' => 'House 4', 'status' => BatchStatus::Harvested, 'arrival_days_ago' => 130, 'harvest_days_ago' => 70, 'bird_count' => 31000, 'mortality' => 890, 'breed' => 'Ross 308'],
            ['house' => 'House 5', 'status' => BatchStatus::Closed, 'arrival_days_ago' => 150, 'harvest_days_ago' => 95, 'bird_count' => 28000, 'mortality' => 760, 'breed' => 'Cobb 500'],
        ];

        $created = collect();

        foreach ($definitions as $index => $def) {
            $house = $activeHouses->firstWhere('name', $def['house'])
                ?? $houses->firstWhere('name', $def['house']);
            if (! $house) {
                continue;
            }

            $arrivalDate = now()->subDays($def['arrival_days_ago'])->toDateString();
            $expectedHarvest = isset($def['harvest_days_ago'])
                ? now()->subDays($def['harvest_days_ago'])->toDateString()
                : now()->addDays(max(10, 45 - $def['arrival_days_ago']))->toDateString();

            $currentPopulation = match ($def['status']) {
                BatchStatus::Closed => 0,
                BatchStatus::Harvested => max(0, $def['bird_count'] - $def['mortality']),
                default => max(1000, $def['bird_count'] - $def['mortality']),
            };

            $batch = PoultryBatch::query()->create([
                'batch_code' => PoultryBatch::nextBatchCode(),
                'poultry_house_id' => $house->id,
                'breed' => $def['breed'],
                'supplier' => 'Vitarich',
                'supplier_company' => 'Vitarich',
                'bird_count' => $def['bird_count'],
                'current_population' => $currentPopulation,
                'arrival_date' => $arrivalDate,
                'expected_harvest_date' => $expectedHarvest,
                'harvest_date' => isset($def['harvest_days_ago']) ? $expectedHarvest : null,
                'birds_harvested' => in_array($def['status'], [BatchStatus::Harvested, BatchStatus::Closed], true)
                    ? $currentPopulation
                    : null,
                'status' => $def['status'],
                'remarks' => match ($def['status']) {
                    BatchStatus::Harvested => 'Completed Vitarich harvest cycle — demo historical batch.',
                    BatchStatus::Closed => 'Closed after full harvest — demo historical batch.',
                    default => 'Active growing batch under Vitarich integrator protocols.',
                },
            ]);

            $batch->flockmen()->sync($flockmen->random(min(2, $flockmen->count()))->pluck('id')->all());
            $created->push($batch->fresh());
        }

        return $created;
    }

    private function seedInventory(): void
    {
        $items = [
            ['name' => 'Grower Feed', 'category' => InventoryCategory::Feed, 'unit' => 'sacks', 'current_stock' => 180, 'reorder_level' => 60, 'critical_level' => 30],
            ['name' => 'Layer Premix', 'category' => InventoryCategory::Feed, 'unit' => 'sacks', 'current_stock' => 8, 'reorder_level' => 20, 'critical_level' => 10],
            ['name' => 'Electrolytes', 'category' => InventoryCategory::Medicine, 'unit' => 'bottles', 'current_stock' => 5, 'reorder_level' => 12, 'critical_level' => 6],
            ['name' => 'Foot Mat Disinfectant', 'category' => InventoryCategory::Supply, 'unit' => 'liters', 'current_stock' => 12, 'reorder_level' => 20, 'critical_level' => 8, 'expires_at' => now()->addDays(12)->toDateString()],
            ['name' => 'Biosecurity Sprayer', 'category' => InventoryCategory::Supply, 'unit' => 'units', 'current_stock' => 3, 'reorder_level' => 2, 'critical_level' => 1],
        ];

        foreach ($items as $item) {
            InventoryItem::query()->firstOrCreate(['name' => $item['name']], $item);
        }

        InventoryItem::query()->where('name', 'Starter Feed')->update(['current_stock' => 95, 'reorder_level' => 80]);
        InventoryItem::query()->where('name', 'Finisher Feed')->update(['current_stock' => 42, 'reorder_level' => 80, 'critical_level' => 25]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     * @param  \Illuminate\Support\Collection<int, User>  $flockmen
     */
    private function seedFeedRecords($batches, InventoryItem $feedItem, $flockmen): void
    {
        foreach ($batches as $batchIndex => $batch) {
            $endDate = $batch->harvest_date ?? now();
            $cursor = Carbon::parse($batch->arrival_date)->copy();

            while ($cursor->lte($endDate)) {
                foreach ([2, 5] as $dayOffset) {
                    $date = $cursor->copy()->addDays($dayOffset);
                    if ($date->gt($endDate)) {
                        continue;
                    }

                    $recordedAt = $date->copy()->setTime(7, 15)->addMinutes(random_int(0, 90));

                    FeedRecord::query()->create([
                        'poultry_batch_id' => $batch->id,
                        'record_date' => $date->toDateString(),
                        'inventory_item_id' => $feedItem->id,
                        'quantity' => random_int(18, 42) + (random_int(0, 10) / 10) + ($batchIndex * 0.5),
                        'remarks' => 'Feed allocation',
                        'recorded_by' => $flockmen->random()->id,
                        'created_at' => $recordedAt,
                        'updated_at' => $recordedAt,
                    ]);
                }

                $cursor->addWeek();
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     * @param  \Illuminate\Support\Collection<int, User>  $flockmen
     */
    private function seedMedicineRecords($batches, InventoryItem $medicineItem, $flockmen): void
    {
        foreach ($batches as $batchIndex => $batch) {
            $endDate = $batch->harvest_date ?? now();
            $cursor = Carbon::parse($batch->arrival_date)->copy()->addWeek();

            while ($cursor->lte($endDate)) {
                $recordedAt = $cursor->copy()->setTime(14, 30);

                MedicineRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $cursor->toDateString(),
                    'inventory_item_id' => $medicineItem->id,
                    'quantity' => random_int(2, 6),
                    'dosage' => '1 ml per liter drinking water',
                    'purpose' => ['Stress recovery', 'Vitamin supplement', 'Heat stress support'][$batchIndex % 3],
                    'remarks' => 'Scheduled administration',
                    'recorded_by' => $flockmen->random()->id,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                $cursor->addWeeks(2);
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     * @param  \Illuminate\Support\Collection<int, User>  $flockmen
     */
    private function seedMortalityRecords($batches, $flockmen): void
    {
        $causes = ['Heat stress', 'Unknown', 'Injury', 'Respiratory stress', 'Smothering'];

        foreach ($batches as $batchIndex => $batch) {
            $endDate = Carbon::parse($batch->harvest_date ?? now());
            $cursor = Carbon::parse($batch->arrival_date)->copy()->addDays(2);

            while ($cursor->lte($endDate)) {
                $deaths = random_int(0, 8);
                if ($deaths === 0 && $cursor->diffInDays($endDate) > 5) {
                    $cursor->addDays(2);
                    continue;
                }

                $recordedAt = $cursor->copy()->setTime(16, 45);
                $deathCount = max(1, $deaths);

                $record = MortalityRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $cursor->toDateString(),
                    'death_count' => $deathCount,
                    'cause' => $causes[($batchIndex + $cursor->day) % count($causes)],
                    'description' => 'Field count recorded during afternoon rounds.',
                    'recorded_by' => $flockmen->random()->id,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                $recentWindow = $cursor->gte(now()->subDays(30));
                $attachPhotos = $recentWindow ? random_int(0, 10) > 2 : random_int(0, 10) > 5;

                if ($attachPhotos) {
                    $photoCount = random_int(1, min(3, MortalityImageService::MAX_IMAGES_PER_RECORD));
                    for ($photoIndex = 1; $photoIndex <= $photoCount; $photoIndex++) {
                        [$path, $mime, $size] = DemoImageFactory::storeMortalityImage(
                            $batch->batch_code,
                            $cursor,
                            $photoIndex,
                        );

                        MortalityImage::query()->create([
                            'mortality_record_id' => $record->id,
                            'image_path' => $path,
                            'original_name' => sprintf('mortality_%s_%d.jpg', $cursor->format('Ymd'), $photoIndex),
                            'mime_type' => $mime,
                            'file_size' => $size,
                            'uploaded_by' => $record->recorded_by,
                            'created_at' => $recordedAt,
                            'updated_at' => $recordedAt,
                        ]);
                    }
                }

                $cursor->addDays(2);
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     * @param  \Illuminate\Support\Collection<int, User>  $flockmen
     */
    private function seedObservations($batches, $flockmen): void
    {
        $conditions = [
            ['label' => 'Normal ventilation', 'temp' => 28.5, 'humidity' => 62.0],
            ['label' => 'Hot afternoon — fans at max', 'temp' => 33.2, 'humidity' => 71.0],
            ['label' => 'Cool morning, dry litter', 'temp' => 24.8, 'humidity' => 55.0],
            ['label' => 'Humid after rain', 'temp' => 27.1, 'humidity' => 78.0],
            ['label' => 'Slight ammonia smell noted', 'temp' => 30.4, 'humidity' => 66.0],
        ];

        $observations = [
            'Litter condition is acceptable. Birds active at feeders.',
            'Increased water consumption observed during hot period.',
            'Ventilation curtains adjusted for afternoon heat.',
            'No unusual behavior seen during morning walkthrough.',
            'Minor wet spots near drinker lines — litter topped up.',
        ];

        foreach ($batches as $batchIndex => $batch) {
            $endDate = $batch->harvest_date ?? now();
            $cursor = Carbon::parse($batch->arrival_date)->copy();

            while ($cursor->lte($endDate)) {
                if ($cursor->day % 2 !== 0 && $batchIndex % 2 === 1) {
                    $cursor->addDay();
                    continue;
                }

                $slot = $conditions[($cursor->day + $batchIndex) % count($conditions)];
                $recordedAt = $cursor->copy()->setTime(
                    $cursor->day % 3 === 0 ? 6 : 14,
                    random_int(10, 55),
                );

                FarmObservation::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $cursor->toDateString(),
                    'observation' => $observations[($cursor->day + $batchIndex) % count($observations)],
                    'environmental_conditions' => $slot['label'],
                    'temperature' => $slot['temp'] + random_int(-5, 5) / 10,
                    'humidity' => $slot['humidity'] + random_int(-3, 3),
                    'remarks' => 'Logged from field checklist — not a live sensor feed.',
                    'recorded_by' => $flockmen->random()->id,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                $cursor->addDay();
            }
        }
    }

    private function seedVisitors(User $secretary): void
    {
        $purposes = ['Feed delivery', 'Veterinary visit', 'Equipment maintenance', 'Farm inspection', 'Hatchery representative'];
        $names = ['Juan Dela Cruz', 'Maria Santos', 'Pedro Reyes', 'Ana Lopez', 'Carlos Mendoza', 'FeedCorp Driver', 'AgriSupply Team'];

        for ($i = 150; $i >= 0; $i--) {
            if ($i % 4 !== 0 && $i > 10) {
                continue;
            }

            $date = now()->subDays($i);
            $timeIn = $date->copy()->setTime(random_int(7, 10), random_int(0, 59));
            $checkedOut = $i !== 0 || random_int(0, 1) === 1;
            $timeOut = $checkedOut ? $timeIn->copy()->addHours(random_int(1, 3)) : null;

            Visitor::query()->create([
                'visitor_name' => $names[array_rand($names)],
                'vehicle_info' => random_int(0, 1) ? 'KI-'.random_int(1000, 9999) : null,
                'purpose' => $purposes[array_rand($purposes)],
                'visit_date' => $date->toDateString(),
                'time_in' => $timeIn->format('H:i:s'),
                'time_out' => $timeOut?->format('H:i:s'),
                'qr_code' => 'V-DEMO-'.str_pad((string) (151 - $i), 3, '0', STR_PAD_LEFT),
                'qr_expires_at' => $date->copy()->addHours(24),
                'qr_active' => $i <= 2,
                'sanitation_checklist' => [
                    'foot_bath_completed' => true,
                    'hands_sanitized' => random_int(0, 10) > 1,
                    'protective_gear_worn' => true,
                    'vehicle_disinfected' => random_int(0, 10) > 3,
                ],
                'registered_by' => $secretary->id,
                'created_at' => $timeIn,
                'updated_at' => $timeOut ?? $timeIn,
            ]);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryHouse>  $houses
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     */
    private function seedNotifications(User $manager, $houses, $batches): void
    {
        $house = $houses->first();
        $batch = $batches->first(fn (PoultryBatch $b) => $b->status === BatchStatus::Growing);

        $samples = [
            [
                'type' => NotificationType::LowStock,
                'priority' => NotificationPriority::Warning,
                'title' => 'Low stock: Finisher Feed',
                'message' => 'Finisher Feed is below reorder level (42 sacks remaining).',
                'read_at' => null,
            ],
            [
                'type' => NotificationType::CriticalStock,
                'priority' => NotificationPriority::Critical,
                'title' => 'Critical stock: Layer Premix',
                'message' => 'Layer Premix has reached critical level. Replenish immediately.',
                'read_at' => null,
            ],
            [
                'type' => NotificationType::MortalityAlert,
                'priority' => NotificationPriority::Warning,
                'title' => 'Mortality above daily threshold',
                'message' => 'House 2 reported elevated mortality during afternoon rounds.',
                'read_at' => now()->subDay(),
            ],
            [
                'type' => NotificationType::EnvironmentalAlert,
                'priority' => NotificationPriority::Warning,
                'title' => 'Humidity above range',
                'message' => 'Environmental reading logged above comfortable humidity range.',
                'read_at' => now()->subHours(6),
            ],
            [
                'type' => NotificationType::VisitorCheckIn,
                'priority' => NotificationPriority::Informational,
                'title' => 'Visitor checked in',
                'message' => 'Feed delivery visitor registered at main gate.',
                'read_at' => now()->subHours(2),
            ],
            [
                'type' => NotificationType::HarvestAge,
                'priority' => NotificationPriority::Informational,
                'title' => 'Batch approaching harvest age',
                'message' => 'Review harvest planning for active growing batches.',
                'read_at' => null,
            ],
            [
                'type' => NotificationType::ExpiringInventory,
                'priority' => NotificationPriority::Warning,
                'title' => 'Inventory expiring soon',
                'message' => 'Foot Mat Disinfectant expires within 14 days.',
                'read_at' => null,
            ],
        ];

        foreach ($samples as $index => $sample) {
            AppNotification::query()->firstOrCreate(
                [
                    'user_id' => $manager->id,
                    'title' => $sample['title'],
                ],
                [
                    'type' => $sample['type'],
                    'icon' => $sample['type']->icon(),
                    'priority' => $sample['priority'],
                    'message' => $sample['message'],
                    'poultry_house_id' => $house?->id,
                    'poultry_batch_id' => $batch?->id,
                    'read_at' => $sample['read_at'],
                    'created_at' => now()->subDays(7 - $index),
                    'updated_at' => now()->subDays(7 - $index),
                ],
            );
        }
    }
}
