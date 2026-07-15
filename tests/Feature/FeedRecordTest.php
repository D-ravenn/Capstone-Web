<?php

namespace Tests\Feature;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedRecordTest extends TestCase
{
    use RefreshDatabase;

    private function assignedFlockman(PoultryBatch $batch): User
    {
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->syncWithoutDetaching([$flockman->id]);
        $batch->flockmen()->syncWithoutDetaching([$flockman->id]);

        return $flockman;
    }

    public function test_flockman_records_feed_and_stock_is_deducted(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $response = $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 12.5,
            'record_date' => now()->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('record.quantity', 12.5)
            ->assertJsonPath('record.batch.batch_code', $batch->batch_code);

        $this->assertSame(87.5, $feed->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_transactions', [
            'inventory_item_id' => $feed->id,
            'type' => 'stock_out',
            'quantity' => 12.5,
            'remarks' => "Feed record for batch {$batch->batch_code}",
        ]);
    }

    public function test_flockman_cannot_record_for_unassigned_batch(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 10,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_manager_can_record_for_any_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 20,
            'record_date' => now()->toDateString(),
        ])->assertCreated();
    }

    public function test_secretary_cannot_create_feed_record(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')
            ->postJson('/api/feed-records', [])
            ->assertForbidden();
    }

    public function test_non_feed_item_is_rejected(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medicine->id,
            'quantity' => 5,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('inventory_item_id');
    }

    public function test_inactive_batch_is_rejected(): void
    {
        $batch = PoultryBatch::factory()->harvested()->create();
        $flockman = $this->assignedFlockman($batch);
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 10,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_insufficient_stock_rolls_back_the_record(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 5]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 50,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('feed_records', 0);
        $this->assertSame(5.0, $feed->fresh()->current_stock);
    }

    public function test_future_date_is_rejected(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 10,
            'record_date' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('record_date');
    }

    public function test_flockman_sees_only_records_of_assigned_batches(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        FeedRecord::factory()->create(['poultry_batch_id' => $batch->id]);
        FeedRecord::factory()->create(); // other batch

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/feed-records')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_manager_sees_all_and_can_filter(): void
    {
        $manager = User::factory()->manager()->create();
        $recordA = FeedRecord::factory()->create();
        FeedRecord::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/feed-records')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($manager, 'sanctum')
            ->getJson("/api/feed-records?batch_id={$recordA->poultry_batch_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_feed_items_endpoint_returns_only_feeds_for_flockman(): void
    {
        $flockman = User::factory()->flockman()->create();
        InventoryItem::factory()->feed()->create();
        InventoryItem::factory()->medicine()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/feed-items')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'feed');
    }
}
