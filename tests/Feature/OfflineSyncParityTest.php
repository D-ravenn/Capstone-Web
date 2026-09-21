<?php

namespace Tests\Feature;

use App\Enums\InventoryCategory;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfflineSyncParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_pull_without_since_includes_older_than_seven_days_records(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $old = FeedRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->subDays(20)->toDateString(),
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ]);
        $old->forceFill([
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ])->saveQuietly();

        $response = $this->actingAs($manager, 'sanctum')->getJson('/api/sync/pull?device_id=demo-phone');

        $response->assertOk();
        $ids = collect($response->json('data.feed_records'))->pluck('id');
        $this->assertTrue($ids->contains($old->id));
        $this->assertTrue((bool) $response->json('data.batches'));
    }

    public function test_sync_push_persists_feed_records(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $feedItem = InventoryItem::factory()->create([
            'category' => InventoryCategory::Feed,
            'current_stock' => 100,
        ]);

        $response = $this->actingAs($flockman, 'sanctum')->postJson('/api/sync/push', [
            'device_id' => 'demo-phone-2',
            'records' => [
                [
                    'type' => 'feed',
                    'client_uuid' => 'offline-feed-1',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'inventory_item_id' => $feedItem->id,
                        'quantity' => 5,
                        'record_date' => now()->toDateString(),
                        'remarks' => 'Offline feed sync',
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('results.0.type', 'feed');

        $this->assertDatabaseCount('feed_records', 1);
        $this->assertDatabaseHas('feed_records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feedItem->id,
            'quantity' => 5,
        ]);
    }

    public function test_sync_pull_includes_weight_records_for_manager(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        app(\App\Services\WeightPricingService::class)->ensureDefaults();

        $record = \App\Models\WeightRecord::query()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
            'avg_weight_kg' => 1.75,
            'birds_weighed' => 40,
            'estimated_total_kg' => 70,
            'weight_category' => '1.5 – 2 kg',
            'recorded_by' => $manager->id,
            'client_uuid' => 'pull-weight-1',
        ]);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/sync/pull?device_id=weight-pull')
            ->assertOk();

        $ids = collect($response->json('data.weight_records'))->pluck('id');
        $this->assertTrue($ids->contains($record->id));
        $this->assertArrayNotHasKey('price_per_kg', $response->json('data.weight_records.0'));
        $this->assertArrayNotHasKey('projected_revenue', $response->json('data.weight_records.0'));
    }
}
