<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_and_secretary_can_list_items(): void
    {
        InventoryItem::factory()->count(3)->create();

        foreach (['manager', 'secretary'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/inventory-items')
                ->assertOk()
                ->assertJsonCount(3, 'data')
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'category',
                            'category_color',
                            'category_text_color',
                        ],
                    ],
                ]);
        }
    }

    public function test_flockman_cannot_access_inventory(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/inventory-items')
            ->assertForbidden();
    }

    public function test_item_can_be_created_with_opening_stock(): void
    {
        $secretary = User::factory()->secretary()->create();

        $response = $this->actingAs($secretary, 'sanctum')->postJson('/api/inventory-items', [
            'name' => 'Grower Feed',
            'category' => 'feed',
            'unit' => 'sacks',
            'reorder_level' => 50,
            'initial_stock' => 120,
        ]);

        $response->assertCreated()
            ->assertJsonPath('item.current_stock', 120)
            ->assertJsonPath('item.is_low_stock', false);

        $this->assertDatabaseHas('inventory_transactions', [
            'type' => 'stock_in',
            'quantity' => 120,
            'remarks' => 'Opening stock',
            'recorded_by' => $secretary->id,
        ]);
    }

    public function test_item_creation_is_validated(): void
    {
        $manager = User::factory()->manager()->create();
        InventoryItem::factory()->create(['name' => 'Starter Feed']);

        $this->actingAs($manager, 'sanctum')->postJson('/api/inventory-items', [
            'name' => 'Starter Feed',
            'category' => 'invalid',
            'unit' => '',
            'reorder_level' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'unit', 'reorder_level']);
    }

    public function test_stock_in_increases_stock_and_records_transaction(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create([
            'current_stock' => 100,
            'recorded_stock' => 100,
        ]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-in", [
                'quantity' => 50,
                'remarks' => 'Delivery from supplier',
            ])->assertOk()
            ->assertJsonPath('item.current_stock', 150)
            ->assertJsonPath('item.recorded_stock', 150);

        $this->assertDatabaseHas('inventory_transactions', [
            'inventory_item_id' => $item->id,
            'type' => 'stock_in',
            'quantity' => 50,
            'stock_after' => 150,
        ]);
    }

    public function test_stock_out_decreases_current_but_keeps_recorded_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create([
            'current_stock' => 100,
            'recorded_stock' => 100,
        ]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", [
                'quantity' => 30,
            ])->assertOk()
            ->assertJsonPath('item.current_stock', 70)
            ->assertJsonPath('item.recorded_stock', 100);
    }

    public function test_stock_out_cannot_exceed_available_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create(['current_stock' => 10]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", [
                'quantity' => 25,
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertSame(10.0, $item->fresh()->current_stock);
    }

    public function test_zero_or_negative_movements_are_rejected(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-in", ['quantity' => 0])
            ->assertUnprocessable();

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", ['quantity' => -5])
            ->assertUnprocessable();
    }

    public function test_low_stock_filter_and_flag(): void
    {
        $manager = User::factory()->manager()->create();
        InventoryItem::factory()->create(['current_stock' => 100, 'reorder_level' => 20]);
        $low = InventoryItem::factory()->lowStock()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/inventory-items?low_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame($low->id, $response->json('data.0.id'));
        $this->assertTrue($response->json('data.0.is_low_stock'));
    }

    public function test_category_filter(): void
    {
        $manager = User::factory()->manager()->create();
        InventoryItem::factory()->feed()->create();
        InventoryItem::factory()->medicine()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/inventory-items?category=feed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'feed');
    }

    public function test_update_cannot_change_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create(['current_stock' => 100]);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/inventory-items/{$item->id}", [
                'name' => 'Renamed Item',
                'category' => $item->category->value,
                'unit' => $item->unit,
                'reorder_level' => 25,
                'current_stock' => 9999, // must be ignored
            ])->assertOk()
            ->assertJsonPath('item.current_stock', 100)
            ->assertJsonPath('item.name', 'Renamed Item');
    }

    public function test_transaction_history_is_returned_latest_first(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create(['current_stock' => 0]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-in", ['quantity' => 100]);
        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", ['quantity' => 40]);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson("/api/inventory-items/{$item->id}/transactions")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame('stock_out', $response->json('data.0.type'));
        $this->assertSame(60.0, (float) $response->json('data.0.stock_after'));
    }

    public function test_transaction_history_can_sort_oldest_first(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->create(['current_stock' => 0]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-in", ['quantity' => 100]);
        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", ['quantity' => 40]);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson("/api/inventory-items/{$item->id}/transactions?direction=asc")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame('stock_in', $response->json('data.0.type'));
        $this->assertSame(100.0, (float) $response->json('data.0.stock_after'));
    }
}
