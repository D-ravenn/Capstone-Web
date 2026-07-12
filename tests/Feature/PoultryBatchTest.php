<?php

namespace Tests\Feature;

use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoultryBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_and_secretary_can_create_batch(): void
    {
        foreach (['manager', 'secretary'] as $role) {
            $user = User::factory()->{$role}()->create();
            $house = PoultryHouse::factory()->create(['capacity' => 40000]);

            $response = $this->actingAs($user, 'sanctum')->postJson('/api/poultry-batches', [
                'poultry_house_id' => $house->id,
                'breed' => 'Cobb 500',
                'initial_quantity' => 38000,
                'arrival_date' => now()->toDateString(),
            ]);

            $response->assertCreated()
                ->assertJsonPath('batch.breed', 'Cobb 500')
                ->assertJsonPath('batch.current_quantity', 38000)
                ->assertJsonPath('batch.status', 'active');

            $this->assertMatchesRegularExpression(
                '/^B-\d{4}-\d{3}$/',
                $response->json('batch.batch_code'),
            );
        }
    }

    public function test_flockman_cannot_create_batch(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->postJson('/api/poultry-batches', [])
            ->assertForbidden();
    }

    public function test_house_cannot_hold_two_active_batches(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['capacity' => 40000]);
        PoultryBatch::factory()->create(['poultry_house_id' => $house->id]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Ross 308',
            'initial_quantity' => 1000,
            'arrival_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_house_id');
    }

    public function test_harvested_house_can_receive_new_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['capacity' => 40000]);
        PoultryBatch::factory()->harvested()->create(['poultry_house_id' => $house->id]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Ross 308',
            'initial_quantity' => 1000,
            'arrival_date' => now()->toDateString(),
        ])->assertCreated();
    }

    public function test_quantity_cannot_exceed_house_capacity(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['capacity' => 40000]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'initial_quantity' => 45000,
            'arrival_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('initial_quantity');
    }

    public function test_archived_house_cannot_receive_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->archived()->create(['capacity' => 40000]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'initial_quantity' => 1000,
            'arrival_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_house_id');
    }

    public function test_flockmen_can_be_assigned_to_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['capacity' => 40000]);
        $flockmen = User::factory()->flockman()->count(2)->create();

        $response = $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'initial_quantity' => 1000,
            'arrival_date' => now()->toDateString(),
            'flockman_ids' => $flockmen->pluck('id')->all(),
        ]);

        $response->assertCreated()->assertJsonCount(2, 'batch.flockmen');
    }

    public function test_non_flockman_cannot_be_assigned(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['capacity' => 40000]);
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'initial_quantity' => 1000,
            'arrival_date' => now()->toDateString(),
            'flockman_ids' => [$secretary->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('flockman_ids');
    }

    public function test_flockman_sees_only_assigned_active_batches(): void
    {
        $flockman = User::factory()->flockman()->create();
        $assigned = PoultryBatch::factory()->create();
        $assigned->flockmen()->sync([$flockman->id]);
        PoultryBatch::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/my-batches')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.batch_code', $assigned->batch_code);
    }

    public function test_manager_can_harvest_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest")
            ->assertOk()
            ->assertJsonPath('batch.status', 'harvested');

        // A finished batch cannot be harvested again or edited.
        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest")
            ->assertUnprocessable();

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/poultry-batches/{$batch->id}", [
                'poultry_house_id' => $batch->poultry_house_id,
                'breed' => 'Changed',
                'initial_quantity' => $batch->initial_quantity,
                'arrival_date' => $batch->arrival_date->toDateString(),
            ])->assertUnprocessable();
    }

    public function test_secretary_cannot_harvest_or_close(): void
    {
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest")
            ->assertForbidden();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/close")
            ->assertForbidden();
    }

    public function test_initial_quantity_locked_after_monitoring_starts(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create([
            'initial_quantity' => 1000,
            'current_quantity' => 990, // deaths already recorded
        ]);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/poultry-batches/{$batch->id}", [
                'poultry_house_id' => $batch->poultry_house_id,
                'breed' => $batch->breed,
                'initial_quantity' => 1200,
                'arrival_date' => $batch->arrival_date->toDateString(),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('initial_quantity');
    }

    public function test_batch_history_via_status_filter(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryBatch::factory()->create();
        PoultryBatch::factory()->harvested()->create();
        PoultryBatch::factory()->closed()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-batches?status=harvested')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-batches')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
