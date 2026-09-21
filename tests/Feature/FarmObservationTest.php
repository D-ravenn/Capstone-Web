<?php

namespace Tests\Feature;

use App\Models\FarmObservation;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmObservationTest extends TestCase
{
    use RefreshDatabase;

    private function assignedFlockman(PoultryBatch $batch): User
    {
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->syncWithoutDetaching([$flockman->id]);
        $batch->flockmen()->syncWithoutDetaching([$flockman->id]);

        return $flockman;
    }

    public function test_flockman_records_observation(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Birds are active and eating well.',
            'environmental_conditions' => 'Normal temperature, good ventilation',
            'remarks' => 'No issues noted',
            'record_date' => now()->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('observation.observation', 'Birds are active and eating well.')
            ->assertJsonPath('observation.environmental_conditions', 'Normal temperature, good ventilation');
    }

    public function test_observation_and_environmental_conditions_are_required(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['observation', 'environmental_conditions']);
    }

    public function test_flockman_cannot_record_for_unassigned_batch(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Test',
            'environmental_conditions' => 'Normal',
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_inactive_batch_is_rejected(): void
    {
        $batch = PoultryBatch::factory()->harvested()->create();
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Test',
            'environmental_conditions' => 'Normal',
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_secretary_cannot_create_but_can_view(): void
    {
        $secretary = User::factory()->secretary()->create();
        FarmObservation::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->postJson('/api/farm-observations', [])
            ->assertForbidden();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/farm-observations')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_manager_can_record_for_any_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($manager, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Routine check completed.',
            'environmental_conditions' => 'Cool and dry',
            'record_date' => now()->toDateString(),
        ])->assertCreated();
    }

    public function test_flockman_sees_only_observations_of_assigned_batches(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        FarmObservation::factory()->create(['poultry_batch_id' => $batch->id]);
        FarmObservation::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/farm-observations')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_api_returns_observed_signs_when_recorded(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        $signs = ['Piang', 'Sipon', 'Sneezing'];

        $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Birds showing mild respiratory signs.',
            'environmental_conditions' => 'Normal',
            'observed_signs' => $signs,
            'record_date' => now()->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('observation.observed_signs', $signs);
    }

    public function test_api_returns_null_observed_signs_when_not_recorded(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Routine check, no signs noted.',
            'environmental_conditions' => 'Normal',
            'record_date' => now()->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('observation.observed_signs', null);
    }
}
