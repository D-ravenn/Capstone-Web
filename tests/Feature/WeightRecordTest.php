<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\WeightPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeightRecordTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{batch: PoultryBatch, payload: array<string, mixed>}
     */
    private function growingBatchPayload(?User $recorder = null): array
    {
        app(WeightPricingService::class)->ensureDefaults();

        $batch = PoultryBatch::factory()->create([
            'status' => BatchStatus::Growing,
            'current_population' => 1000,
        ]);

        return [
            'batch' => $batch,
            'payload' => [
                'poultry_batch_id' => $batch->id,
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 1.85,
                'birds_weighed' => 50,
                'remarks' => 'Sample weigh',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function assertNoConfidentialFields(array $record): void
    {
        foreach ([
            'price_per_kg',
            'projected_revenue',
            'vitarich_revenue',
            'manure_revenue',
            'expenses',
            'net_profit',
        ] as $key) {
            $this->assertArrayNotHasKey($key, $record);
        }
    }

    public function test_manager_can_create_and_list_weight_records(): void
    {
        $manager = User::factory()->manager()->create();
        ['batch' => $batch, 'payload' => $payload] = $this->growingBatchPayload();

        $create = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated()
            ->assertJsonPath('record.avg_weight_kg', 1.85)
            ->assertJsonPath('record.birds_weighed', 50)
            ->assertJsonPath('record.estimated_total_kg', 92.5)
            ->assertJsonPath('record.batch.id', $batch->id);

        $this->assertNotEmpty($create->json('record.weight_category'));
        $this->assertNoConfidentialFields($create->json('record'));

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/weight-records')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $create->json('record.id'));

        $this->assertDatabaseHas('weight_records', [
            'poultry_batch_id' => $batch->id,
            'avg_weight_kg' => 1.85,
            'birds_weighed' => 50,
            'estimated_total_kg' => 92.5,
            'recorded_by' => $manager->id,
        ]);
    }

    public function test_secretary_can_create_and_list_without_financial_fields(): void
    {
        $secretary = User::factory()->secretary()->create();
        ['payload' => $payload] = $this->growingBatchPayload();

        $create = $this->actingAs($secretary, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated();

        $this->assertNoConfidentialFields($create->json('record'));

        $list = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/weight-records')
            ->assertOk();

        $this->assertNoConfidentialFields($list->json('data.0'));
    }

    public function test_flockman_cannot_create_or_list_weight_records(): void
    {
        $flockman = User::factory()->flockman()->create();
        ['payload' => $payload] = $this->growingBatchPayload();

        $this->actingAs($flockman, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertForbidden();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/weight-records')
            ->assertForbidden();

        $this->assertDatabaseCount('weight_records', 0);
    }

    public function test_validation_rejects_invalid_weight_date_batch_and_birds(): void
    {
        $manager = User::factory()->manager()->create();
        ['batch' => $batch] = $this->growingBatchPayload();
        $harvested = PoultryBatch::factory()->harvested()->create();

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                'poultry_batch_id' => $batch->id,
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 0.05,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avg_weight_kg']);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                'poultry_batch_id' => $batch->id,
                'record_date' => now()->addDay()->toDateString(),
                'avg_weight_kg' => 1.5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['record_date']);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                'poultry_batch_id' => 999999,
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 1.5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['poultry_batch_id']);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                'poultry_batch_id' => $harvested->id,
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 1.5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['poultry_batch_id']);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                'poultry_batch_id' => $batch->id,
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 1.5,
                'birds_weighed' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['birds_weighed']);
    }

    public function test_defaults_birds_weighed_to_current_population(): void
    {
        $manager = User::factory()->manager()->create();
        ['batch' => $batch, 'payload' => $payload] = $this->growingBatchPayload();
        unset($payload['birds_weighed']);

        $response = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated()
            ->assertJsonPath('record.birds_weighed', 1000);

        $this->assertSame(1850.0, (float) $response->json('record.estimated_total_kg'));
    }

    public function test_client_uuid_replay_and_conflict(): void
    {
        $manager = User::factory()->manager()->create();
        ['payload' => $payload] = $this->growingBatchPayload();
        $payload['client_uuid'] = 'weight-uuid-1';

        $first = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated();

        $replay = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertOk()
            ->assertJsonPath('record.id', $first->json('record.id'))
            ->assertJsonPath('record.client_uuid', 'weight-uuid-1');

        $this->assertDatabaseCount('weight_records', 1);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', [
                ...$payload,
                'avg_weight_kg' => 2.1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('error', 'idempotency_conflict');

        $this->assertDatabaseCount('weight_records', 1);
        $this->assertSame($first->json('record.id'), $replay->json('record.id'));
    }

    public function test_client_uuid_is_isolated_per_user(): void
    {
        $manager = User::factory()->manager()->create();
        $other = User::factory()->secretary()->create();
        ['payload' => $payload] = $this->growingBatchPayload();
        $payload['client_uuid'] = 'shared-weight-uuid';

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated();

        $this->actingAs($other, 'sanctum')
            ->postJson('/api/weight-records', $payload)
            ->assertCreated();

        $this->assertDatabaseCount('weight_records', 2);
    }

    public function test_list_supports_batch_and_date_filters(): void
    {
        $manager = User::factory()->manager()->create();
        app(WeightPricingService::class)->ensureDefaults();

        $batchA = PoultryBatch::factory()->create(['status' => BatchStatus::Growing]);
        $batchB = PoultryBatch::factory()->create(['status' => BatchStatus::Growing]);

        WeightRecord::query()->create([
            'poultry_batch_id' => $batchA->id,
            'record_date' => now()->subDays(2)->toDateString(),
            'avg_weight_kg' => 1.2,
            'birds_weighed' => 10,
            'estimated_total_kg' => 12,
            'weight_category' => 'Test',
            'recorded_by' => $manager->id,
        ]);
        WeightRecord::query()->create([
            'poultry_batch_id' => $batchB->id,
            'record_date' => now()->toDateString(),
            'avg_weight_kg' => 1.8,
            'birds_weighed' => 10,
            'estimated_total_kg' => 18,
            'weight_category' => 'Test',
            'recorded_by' => $manager->id,
        ]);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/weight-records?batch_id='.$batchB->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.batch.id', $batchB->id);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/weight-records?date_from='.now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_web_weight_store_still_works_via_service(): void
    {
        $manager = User::factory()->manager()->create();
        app(WeightPricingService::class)->ensureDefaults();
        $batch = PoultryBatch::factory()->create([
            'status' => BatchStatus::Growing,
            'current_population' => 800,
        ]);

        $this->actingAs($manager)
            ->post(route('web.poultry-batches.weights.store', $batch), [
                'record_date' => now()->toDateString(),
                'avg_weight_kg' => 1.5,
                'remarks' => 'Web weigh',
            ])
            ->assertRedirect(route('web.poultry-batches.show', $batch));

        $this->assertDatabaseHas('weight_records', [
            'poultry_batch_id' => $batch->id,
            'avg_weight_kg' => 1.5,
            'birds_weighed' => 800,
            'estimated_total_kg' => 1200,
            'recorded_by' => $manager->id,
            'client_uuid' => null,
        ]);
    }

    public function test_sync_push_and_pull_weight_for_manager(): void
    {
        $manager = User::factory()->manager()->create();
        ['batch' => $batch, 'payload' => $payload] = $this->growingBatchPayload();

        $push = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', [
            'device_id' => 'manager-phone',
            'records' => [
                [
                    'type' => 'weight',
                    'client_uuid' => 'offline-weight-1',
                    'payload' => $payload,
                ],
            ],
        ]);

        $push->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('results.0.type', 'weight')
            ->assertJsonPath('results.0.client_uuid', 'offline-weight-1');

        $this->assertDatabaseCount('weight_records', 1);

        $pull = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/sync/pull?device_id=manager-phone')
            ->assertOk();

        $ids = collect($pull->json('data.weight_records'))->pluck('id');
        $this->assertTrue($ids->contains($push->json('results.0.weight_record_id')));
        $this->assertNoConfidentialFields($pull->json('data.weight_records.0'));
    }

    public function test_sync_push_weight_replay_and_flockman_rejected(): void
    {
        $manager = User::factory()->manager()->create();
        $flockman = User::factory()->flockman()->create();
        ['payload' => $payload] = $this->growingBatchPayload();

        $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', [
            'records' => [[
                'type' => 'weight',
                'client_uuid' => 'offline-weight-replay',
                'payload' => $payload,
            ]],
        ])->assertOk();

        $replay = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', [
            'records' => [[
                'type' => 'weight',
                'client_uuid' => 'offline-weight-replay',
                'payload' => $payload,
            ]],
        ])->assertOk();

        $this->assertTrue((bool) $replay->json('results.0.replayed'));
        $this->assertDatabaseCount('weight_records', 1);

        $flockmanPush = $this->actingAs($flockman, 'sanctum')->postJson('/api/sync/push', [
            'records' => [[
                'type' => 'weight',
                'client_uuid' => 'flockman-weight',
                'payload' => $payload,
            ]],
        ]);

        $flockmanPush->assertStatus(207);
        $this->assertSame(0, $flockmanPush->json('processed'));
        $this->assertNotEmpty($flockmanPush->json('errors'));
        $this->assertDatabaseCount('weight_records', 1);

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/sync/pull')
            ->assertOk()
            ->assertJsonPath('data.weight_records', []);
    }
}
