<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_assign_flockmen_when_creating_house(): void
    {
        $manager = User::factory()->manager()->create();
        $flockmen = User::factory()->flockman()->count(2)->create();

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-houses', [
            'name' => 'House Alpha',
            'capacity' => 10000,
            'flockman_ids' => $flockmen->pluck('id')->all(),
        ])->assertCreated()
            ->assertJsonCount(2, 'house.flockmen');

        $this->assertDatabaseCount('house_assignments', 2);
    }

    public function test_non_flockman_cannot_be_assigned_to_house(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-houses', [
            'name' => 'House Beta',
            'capacity' => 10000,
            'flockman_ids' => [$secretary->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('flockman_ids.0');
    }

    public function test_updating_house_staff_realigns_growing_batch_roster(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create();
        $batch = PoultryBatch::factory()->create(['poultry_house_id' => $house->id]);
        $old = User::factory()->flockman()->create();
        $new = User::factory()->flockman()->create();
        $house->flockmen()->sync([$old->id]);
        $batch->flockmen()->sync([$old->id]);

        $this->actingAs($manager, 'sanctum')->putJson("/api/poultry-houses/{$house->id}", [
            'name' => $house->name,
            'capacity' => $house->capacity,
            'status' => $house->status->value,
            'flockman_ids' => [$new->id],
        ])->assertOk()
            ->assertJsonPath('house.flockmen.0.id', $new->id);

        $this->assertTrue($batch->fresh()->flockmen->contains('id', $new->id));
        $this->assertFalse($batch->fresh()->flockmen->contains('id', $old->id));
    }

    public function test_flockman_cannot_record_feed_outside_assigned_house(): void
    {
        $flockman = User::factory()->flockman()->create();
        $allowedHouse = PoultryHouse::factory()->create();
        $blockedHouse = PoultryHouse::factory()->create();
        $allowedHouse->flockmen()->sync([$flockman->id]);

        $allowedBatch = PoultryBatch::factory()->create(['poultry_house_id' => $allowedHouse->id]);
        $blockedBatch = PoultryBatch::factory()->create(['poultry_house_id' => $blockedHouse->id]);
        $item = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $allowedBatch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'record_date' => now()->toDateString(),
        ])->assertCreated();

        $this->actingAs($flockman, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $blockedBatch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_web_user_create_assigns_houses_for_flockman(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['name' => 'Web House']);

        $this->actingAs($manager)
            ->post(route('web.users.store'), [
                'name' => 'Juan Flockman',
                'email' => 'juan.flockman@riamelfarm.com',
                'role' => 'flockman',
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
                'poultry_house_id' => $house->id,
            ])
            ->assertRedirect(route('web.users.index'));

        $flockman = User::query()->where('email', 'juan.flockman@riamelfarm.com')->firstOrFail();
        $this->assertTrue($flockman->assignedHouses->contains('id', $house->id));
    }

    public function test_web_user_update_realigns_growing_batch_roster(): void
    {
        $manager = User::factory()->manager()->create();
        $oldHouse = PoultryHouse::factory()->create();
        $newHouse = PoultryHouse::factory()->create();
        $batch = PoultryBatch::factory()->create(['poultry_house_id' => $newHouse->id]);
        $flockman = User::factory()->flockman()->create();
        $oldHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([]);

        $this->actingAs($manager)
            ->put(route('web.users.update', $flockman), [
                'name' => $flockman->name,
                'email' => $flockman->email,
                'role' => 'flockman',
                'poultry_house_id' => $newHouse->id,
            ])
            ->assertRedirect(route('web.users.index'));

        $this->assertTrue($flockman->fresh()->assignedHouses->contains('id', $newHouse->id));
        $this->assertFalse($flockman->fresh()->assignedHouses->contains('id', $oldHouse->id));
        $this->assertTrue($batch->fresh()->flockmen->contains('id', $flockman->id));
    }
}
