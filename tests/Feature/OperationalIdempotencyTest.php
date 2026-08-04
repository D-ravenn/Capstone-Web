<?php

namespace Tests\Feature;

use App\Enums\InventoryCategory;
use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\MedicineRecord;
use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_create_replay_and_conflict(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 100,
        ]);

        $payload = [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 5,
            'record_date' => now()->toDateString(),
            'remarks' => 'idempotent feed',
            'client_uuid' => 'feed-uuid-1',
        ];

        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', $payload);
        $first->assertCreated()->assertJsonPath('record.id', FeedRecord::query()->value('id'));

        $second = $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', $payload);
        $second->assertOk()
            ->assertJsonPath('record.id', $first->json('record.id'))
            ->assertJsonPath('record.client_uuid', 'feed-uuid-1');

        $this->assertDatabaseCount('feed_records', 1);
        $this->assertSame(95.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseCount('inventory_transactions', 1);

        $conflict = $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', [
            ...$payload,
            'quantity' => 9,
        ]);
        $conflict->assertStatus(409)
            ->assertJsonPath('error', 'idempotency_conflict');

        $this->assertDatabaseCount('feed_records', 1);
        $this->assertSame(95.0, (float) $item->fresh()->current_stock);
    }

    public function test_feed_client_uuid_is_isolated_per_user(): void
    {
        $manager = User::factory()->manager()->create();
        $other = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 100,
        ]);

        $payload = [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'record_date' => now()->toDateString(),
            'client_uuid' => 'shared-feed-uuid',
        ];

        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', $payload);
        $first->assertCreated();

        $second = $this->actingAs($other, 'sanctum')->postJson('/api/feed-records', $payload);
        $second->assertCreated();

        $this->assertDatabaseCount('feed_records', 2);
        $this->assertNotSame($first->json('record.id'), $second->json('record.id'));
        $this->assertSame(96.0, (float) $item->fresh()->current_stock);
    }

    public function test_medicine_create_replay_deducts_stock_once(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Medicine,
            'current_stock' => 50,
        ]);

        $payload = [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 3,
            'dosage' => '1 ml',
            'purpose' => 'Treatment',
            'record_date' => now()->toDateString(),
            'client_uuid' => 'med-uuid-1',
        ];

        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/medicine-records', $payload);
        $first->assertCreated();

        $second = $this->actingAs($manager, 'sanctum')->postJson('/api/medicine-records', $payload);
        $second->assertOk()->assertJsonPath('record.id', $first->json('record.id'));

        $this->assertDatabaseCount('medicine_records', 1);
        $this->assertSame(47.0, (float) $item->fresh()->current_stock);
        $this->assertSame(1, InventoryTransaction::query()->count());
    }

    public function test_mortality_replay_does_not_decrement_population_or_duplicate_photos(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 1000]);
        $photo = UploadedFile::fake()->image('bird.jpg');

        $payload = [
            'poultry_batch_id' => $batch->id,
            'death_count' => 4,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'description' => 'idempotent mortality',
            'client_uuid' => 'mort-uuid-1',
        ];

        $first = $this->actingAs($manager, 'sanctum')->post('/api/mortality-records', [
            ...$payload,
            'photos' => [$photo],
        ]);
        $first->assertCreated();

        $second = $this->actingAs($manager, 'sanctum')->post('/api/mortality-records', [
            ...$payload,
            'photos' => [UploadedFile::fake()->image('bird-retry.jpg')],
        ]);
        $second->assertOk()->assertJsonPath('record.id', $first->json('record.id'));

        $this->assertDatabaseCount('mortality_records', 1);
        $this->assertDatabaseCount('mortality_images', 1);
        $this->assertSame(996, (int) $batch->fresh()->current_population);
    }

    public function test_mortality_conflict_rejects_without_side_effects(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 500]);

        $payload = [
            'poultry_batch_id' => $batch->id,
            'death_count' => 2,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'client_uuid' => 'mort-conflict-1',
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ];

        $this->actingAs($manager, 'sanctum')->post('/api/mortality-records', $payload)->assertCreated();

        $this->actingAs($manager, 'sanctum')->post('/api/mortality-records', [
            ...$payload,
            'death_count' => 5,
            'photos' => [UploadedFile::fake()->image('b.jpg')],
        ])->assertStatus(409);

        $this->assertDatabaseCount('mortality_records', 1);
        $this->assertDatabaseCount('mortality_images', 1);
        $this->assertSame(498, (int) $batch->fresh()->current_population);
    }

    public function test_observation_replay_and_user_isolation(): void
    {
        $manager = User::factory()->manager()->create();
        $other = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $payload = [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Birds active',
            'environmental_conditions' => 'Normal',
            'temperature' => 30,
            'humidity' => 70,
            'record_date' => now()->toDateString(),
            'client_uuid' => 'obs-uuid-1',
        ];

        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/farm-observations', $payload);
        $first->assertCreated();

        $replay = $this->actingAs($manager, 'sanctum')->postJson('/api/farm-observations', $payload);
        $replay->assertOk()->assertJsonPath('observation.id', $first->json('observation.id'));

        $otherCreate = $this->actingAs($other, 'sanctum')->postJson('/api/farm-observations', $payload);
        $otherCreate->assertCreated();

        $this->assertDatabaseCount('farm_observations', 2);
    }

    public function test_sync_push_feed_replay_is_safe(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 40,
        ]);

        $body = [
            'device_id' => 'phone-1',
            'records' => [[
                'type' => 'feed',
                'client_uuid' => 'sync-feed-1',
                'payload' => [
                    'poultry_batch_id' => $batch->id,
                    'inventory_item_id' => $item->id,
                    'quantity' => 4,
                    'record_date' => now()->toDateString(),
                    'remarks' => 'sync feed',
                ],
            ]],
        ];

        $first = $this->actingAs($flockman, 'sanctum')->postJson('/api/sync/push', $body);
        $first->assertOk()->assertJsonPath('processed', 1);

        $second = $this->actingAs($flockman, 'sanctum')->postJson('/api/sync/push', $body);
        $second->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('results.0.feed_record_id', $first->json('results.0.feed_record_id'))
            ->assertJsonPath('results.0.replayed', true);

        $this->assertDatabaseCount('feed_records', 1);
        $this->assertDatabaseHas('feed_records', [
            'client_uuid' => 'sync-feed-1',
            'recorded_by' => $flockman->id,
        ]);
        $this->assertSame(36.0, (float) $item->fresh()->current_stock);
    }

    public function test_sync_push_mortality_replay_keeps_single_photo_and_population(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 200]);
        $photo = UploadedFile::fake()->image('m.jpg');
        $binary = base64_encode($photo->getContent());

        $body = [
            'device_id' => 'phone-2',
            'records' => [[
                'type' => 'mortality',
                'client_uuid' => 'sync-mort-1',
                'payload' => [
                    'poultry_batch_id' => $batch->id,
                    'death_count' => 3,
                    'cause' => 'Unknown',
                    'record_date' => now()->toDateString(),
                    'photos' => [[
                        'filename' => 'm.jpg',
                        'mime_type' => 'image/jpeg',
                        'data' => $binary,
                    ]],
                ],
            ]],
        ];

        $first = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', $body);
        $first->assertOk()->assertJsonPath('processed', 1);

        $second = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', $body);
        $second->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('results.0.mortality_record_id', $first->json('results.0.mortality_record_id'))
            ->assertJsonPath('results.0.replayed', true);

        $this->assertDatabaseCount('mortality_records', 1);
        $this->assertDatabaseCount('mortality_images', 1);
        $this->assertSame(197, (int) $batch->fresh()->current_population);
    }

    public function test_omitting_client_uuid_preserves_non_idempotent_creates(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 20,
        ]);

        $payload = [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'record_date' => now()->toDateString(),
        ];

        $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', $payload)->assertCreated();
        $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', $payload)->assertCreated();

        $this->assertDatabaseCount('feed_records', 2);
        $this->assertSame(18.0, (float) $item->fresh()->current_stock);
    }

    public function test_sync_mixed_operations_conflict_does_not_duplicate_successes(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 30,
        ]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'record_date' => now()->toDateString(),
            'client_uuid' => 'mixed-feed-1',
        ])->assertCreated();

        $response = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', [
            'device_id' => 'phone-3',
            'records' => [
                [
                    'type' => 'feed',
                    'client_uuid' => 'mixed-feed-1',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'inventory_item_id' => $item->id,
                        'quantity' => 2,
                        'record_date' => now()->toDateString(),
                    ],
                ],
                [
                    'type' => 'feed',
                    'client_uuid' => 'mixed-feed-1',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'inventory_item_id' => $item->id,
                        'quantity' => 7,
                        'record_date' => now()->toDateString(),
                    ],
                ],
                [
                    'type' => 'observation',
                    'client_uuid' => 'mixed-obs-1',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'observation' => 'ok',
                        'environmental_conditions' => 'ok',
                        'record_date' => now()->toDateString(),
                    ],
                ],
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('processed', 2)
            ->assertJsonPath('errors.0.messages.client_uuid.0', 'This client_uuid was already used with a different payload.');

        $this->assertDatabaseCount('feed_records', 1);
        $this->assertDatabaseCount('farm_observations', 1);
        $this->assertSame(28.0, (float) $item->fresh()->current_stock);
    }
}
