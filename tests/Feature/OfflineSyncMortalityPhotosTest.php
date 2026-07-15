<?php

namespace Tests\Feature;

use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OfflineSyncMortalityPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_push_mortality_with_synced_photos_creates_record_and_images(): void
    {
        Storage::fake('public');

        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $fake = UploadedFile::fake()->image('field_evidence.jpg');
        $binary = base64_encode((string) file_get_contents($fake->getPathname()));

        $response = $this->actingAs($flockman, 'sanctum')->postJson('/api/sync/push', [
            'device_id' => 'demo-phone-1',
            'records' => [
                [
                    'type' => 'mortality',
                    'client_uuid' => 'offline-mortality-1',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'death_count' => 2,
                        'cause' => 'Unknown',
                        'record_date' => now()->toDateString(),
                        'description' => 'Synced from mobile offline queue',
                        'photos' => [
                            [
                                'filename' => 'field_evidence.jpg',
                                'mime_type' => 'image/jpeg',
                                'data' => $binary,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('results.0.type', 'mortality');

        $this->assertDatabaseCount('mortality_records', 1);
        $this->assertDatabaseCount('mortality_images', 1);
    }
}
