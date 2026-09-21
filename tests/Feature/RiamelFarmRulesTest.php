<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\RevenueCategory;
use App\Models\AppNotification;
use App\Models\FarmSetting;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiamelFarmRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_house_cannot_receive_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create([
            'capacity' => 40000,
            'status' => 'maintenance',
        ]);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'bird_count' => 38000,
            'arrival_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Maintenance poultry houses cannot receive production batches.');
    }

    public function test_harvest_recovery_uses_harvested_bird_count(): void
    {
        $batch = PoultryBatch::factory()->harvested()->create([
            'birds_harvested' => 38000,
        ]);

        $this->assertSame(36100, $batch->harvestRecoveryCount());
    }

    public function test_sustained_mortality_alert_fires_after_configured_days(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        FarmSetting::setValue('mortality_sustained_threshold', '90');
        FarmSetting::setValue('mortality_sustained_days', '2');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['bird_count' => 40000, 'current_population' => 39000]);

        foreach ([now()->subDay()->toDateString(), now()->toDateString()] as $index => $date) {
            $this->actingAs($manager, 'sanctum')
                ->post('/api/mortality-records', [
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date,
                    'death_count' => 95,
                    'cause' => 'Unknown',
                    'client_uuid' => '33333333-3333-4333-8333-33333333333'.$index,
                    'photos' => [\Illuminate\Http\UploadedFile::fake()->image("bird-{$index}.jpg")],
                ])
                ->assertSuccessful();
        }

        $this->assertTrue(
            AppNotification::query()
                ->where('type', NotificationType::MortalitySustained)
                ->where('poultry_batch_id', $batch->id)
                ->exists()
        );
    }
}
