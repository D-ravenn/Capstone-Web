<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineRecordTest extends TestCase
{
    use RefreshDatabase;

    private function assignedFlockman(PoultryBatch $batch): User
    {
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->syncWithoutDetaching([$flockman->id]);
        $batch->flockmen()->syncWithoutDetaching([$flockman->id]);

        return $flockman;
    }

    public function test_flockman_records_medicine_and_stock_is_deducted(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 20]);

        $response = $this->actingAs($flockman, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medicine->id,
            'quantity' => 2,
            'dosage' => '5 ml per liter of drinking water',
            'purpose' => 'Vitamins',
            'record_date' => now()->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('record.dosage', '5 ml per liter of drinking water')
            ->assertJsonPath('record.purpose', 'Vitamins');

        $this->assertSame(18.0, $medicine->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_transactions', [
            'inventory_item_id' => $medicine->id,
            'type' => 'stock_out',
            'quantity' => 2,
            'remarks' => "Medicine record for batch {$batch->batch_code}",
        ]);
    }

    public function test_dosage_and_purpose_are_required(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 20]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medicine->id,
            'quantity' => 1,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['dosage', 'purpose']);
    }

    public function test_non_medicine_item_is_rejected(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $feed = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $feed->id,
            'quantity' => 1,
            'dosage' => 'n/a',
            'purpose' => 'Test',
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('inventory_item_id');
    }

    public function test_flockman_cannot_record_for_unassigned_batch(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 20]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medicine->id,
            'quantity' => 1,
            'dosage' => '1 ml',
            'purpose' => 'Treatment',
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_secretary_cannot_create_but_can_view(): void
    {
        $secretary = User::factory()->secretary()->create();
        MedicineRecord::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->postJson('/api/medicine-records', [])
            ->assertForbidden();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/medicine-records')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_insufficient_stock_rolls_back_the_record(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 1]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medicine->id,
            'quantity' => 5,
            'dosage' => '1 ml',
            'purpose' => 'Treatment',
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('medicine_records', 0);
        $this->assertSame(1.0, $medicine->fresh()->current_stock);
    }

    public function test_flockman_sees_only_records_of_assigned_batches(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        MedicineRecord::factory()->create(['poultry_batch_id' => $batch->id]);
        MedicineRecord::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/medicine-records')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_medicine_items_endpoint_returns_only_medicines(): void
    {
        $flockman = User::factory()->flockman()->create();
        InventoryItem::factory()->feed()->create();
        InventoryItem::factory()->medicine()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/medicine-items')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'medicine');
    }
}
