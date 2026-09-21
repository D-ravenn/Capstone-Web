<?php

namespace Tests\Feature\Api;

use App\Enums\BatchStatus;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoultryBatchHarvestTest extends TestCase
{
    use RefreshDatabase;

    /** Test 1 — Manager can perform full Harvest */
    public function test_manager_can_perform_full_harvest(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => '2026-09-10',
                'birds_harvested' => 9500,
                'avg_harvest_weight_kg' => 1.8,
                'harvest_buyer' => 'Vitarich',
            ]);

        $response->assertOk();

        $batch->refresh();
        $this->assertSame(BatchStatus::Harvested, $batch->status);
        $this->assertSame('2026-09-10', $batch->harvest_date->toDateString());
        $this->assertSame(9500, $batch->birds_harvested);
        $this->assertSame(1.8, $batch->avg_harvest_weight_kg);
        $this->assertSame(17100.0, $batch->total_harvest_kg); // 9500 x 1.8
        $this->assertSame('Vitarich', $batch->harvest_buyer);
        $this->assertNull($batch->harvest_price_per_kg);
        $this->assertNull($batch->estimated_harvest_revenue);

        $response->assertJsonPath('batch.harvest_buyer', 'Vitarich');
        $response->assertJsonPath('batch.total_harvest_kg', 17100);
        $response->assertJsonMissingPath('batch.harvest_price_per_kg');
        $response->assertJsonMissingPath('batch.estimated_harvest_revenue');
    }

    /** Test 2 — Recovery uses existing model calculation */
    public function test_recovery_uses_existing_model_calculation(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 10000,
                'avg_harvest_weight_kg' => 1.9,
            ]);

        $response->assertOk();

        $fresh = $batch->fresh();

        // Compare against the model's own method rather than re-deriving
        // the 0.95 rule in the test.
        $response->assertJsonPath('batch.harvest_recovery_count', $fresh->harvestRecoveryCount());
    }

    /** Test 3 — Secretary cannot harvest */
    public function test_secretary_cannot_harvest(): void
    {
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 9000,
                'avg_harvest_weight_kg' => 1.8,
            ])
            ->assertForbidden();
    }

    /** Test 4 — Flockman cannot harvest */
    public function test_flockman_cannot_harvest(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 9000,
                'avg_harvest_weight_kg' => 1.8,
            ])
            ->assertForbidden();
    }

    /** Test 5 — Non-growing batch cannot be harvested */
    public function test_non_growing_batch_cannot_be_harvested(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['status' => BatchStatus::Harvested]);

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 9000,
                'avg_harvest_weight_kg' => 1.8,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Only growing batches can be harvested.');
    }

    /** Test 6 — Required validation */
    public function test_required_harvest_fields_are_validated(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['harvest_date', 'birds_harvested', 'avg_harvest_weight_kg']);
    }

    /** Test 7 — Second Harvest attempt */
    public function test_second_harvest_attempt_is_rejected(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $payload = [
            'harvest_date' => now()->toDateString(),
            'birds_harvested' => 9500,
            'avg_harvest_weight_kg' => 1.8,
        ];

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", $payload)
            ->assertOk();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", $payload)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Only growing batches can be harvested.');

        $this->assertSame(1, PoultryBatch::query()->where('id', $batch->id)->count());
    }

    /** Test 8 — MissingWeight alert is resolved */
    public function test_harvest_resolves_missing_weight_alert(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create([
            'arrival_date' => now()->subDays(20)->toDateString(),
        ]);

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MissingWeight,
            'poultry_batch_id' => $batch->id,
            'archived_at' => null,
        ]);

        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('poultry_batch_id', $batch->id)
            ->where('type', NotificationType::MissingWeight->value)
            ->count());

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 9500,
                'avg_harvest_weight_kg' => 1.8,
            ])
            ->assertOk();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('poultry_batch_id', $batch->id)
            ->where('type', NotificationType::MissingWeight->value)
            ->count());
    }
}