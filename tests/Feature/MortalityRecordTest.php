<?php

namespace Tests\Feature;

use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MortalityRecordTest extends TestCase
{
    use RefreshDatabase;

    private function assignedFlockman(PoultryBatch $batch): User
    {
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->syncWithoutDetaching([$flockman->id]);
        $batch->flockmen()->syncWithoutDetaching([$flockman->id]);

        return $flockman;
    }

    private function evidencePhoto(string $name = 'evidence.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name);
    }

    public function test_flockman_records_mortality_with_am_pm_counts(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 1000]);
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'deaths_am' => 2,
            'deaths_pm' => 3,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto('am-pm.jpg')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('record.death_count', 5)
            ->assertJsonPath('record.deaths_am', 2)
            ->assertJsonPath('record.deaths_pm', 3);

        $this->assertSame(995, $batch->fresh()->current_population);
    }

    public function test_flockman_records_mortality_and_batch_quantity_is_decremented(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 1000]);
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 5,
            'cause' => 'Heat stress',
            'description' => 'Found during morning check',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto()],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('record.death_count', 5)
            ->assertJsonPath('record.cause', 'Heat stress');

        $this->assertSame(995, $batch->fresh()->current_population);
    }

    public function test_mortality_record_can_include_photos_via_photos_field(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 500]);
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 2,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [
                UploadedFile::fake()->image('mortality1.jpg'),
                UploadedFile::fake()->image('mortality2.jpg'),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonCount(2, 'record.photos')
            ->assertJsonStructure(['record' => ['photos' => [['id', 'url', 'original_name']]]]);

        $this->assertDatabaseCount('mortality_images', 2);
        $path = MortalityImage::first()->image_path;
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('mortality/', $path);
    }

    public function test_legacy_images_field_still_works(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 500]);
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'images' => [UploadedFile::fake()->image('legacy.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertDatabaseCount('mortality_images', 1);
    }

    public function test_photo_delete_removes_file_from_storage(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 100]);
        $flockman = $this->assignedFlockman($batch);

        $create = $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [UploadedFile::fake()->image('evidence.jpg')],
        ], ['Accept' => 'application/json']);

        $recordId = $create->json('record.id');
        $photoId = $create->json('record.photos.0.id');
        $path = MortalityImage::first()->image_path;

        $this->actingAs($flockman, 'sanctum')
            ->deleteJson("/api/mortality-records/{$recordId}/photos/{$photoId}")
            ->assertOk();

        $this->assertDatabaseCount('mortality_images', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_rejects_more_than_five_photos(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 100]);
        $flockman = $this->assignedFlockman($batch);

        $files = [];
        for ($i = 0; $i < 6; $i++) {
            $files[] = UploadedFile::fake()->image("mortality{$i}.jpg");
        }

        $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => $files,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos');
    }

    public function test_death_count_cannot_exceed_current_quantity(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->create(['current_population' => 10]);
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 15,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto()],
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors('death_count');

        $this->assertDatabaseCount('mortality_records', 0);
        $this->assertSame(10, $batch->fresh()->current_population);
    }

    public function test_cause_is_required(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->postJson('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'record_date' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cause');
    }

    public function test_flockman_cannot_record_for_unassigned_batch(): void
    {
        Storage::fake('public');

        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto()],
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_inactive_batch_is_rejected(): void
    {
        Storage::fake('public');

        $batch = PoultryBatch::factory()->harvested()->create(['current_population' => 100]);
        $flockman = $this->assignedFlockman($batch);

        $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 1,
            'cause' => 'Unknown',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto()],
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors('poultry_batch_id');
    }

    public function test_secretary_cannot_create_but_can_view(): void
    {
        $secretary = User::factory()->secretary()->create();
        MortalityRecord::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->postJson('/api/mortality-records', [])
            ->assertForbidden();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/mortality-records')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_manager_can_record_for_any_batch(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 200]);

        $this->actingAs($manager, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 3,
            'cause' => 'Injury',
            'record_date' => now()->toDateString(),
            'photos' => [$this->evidencePhoto()],
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(197, $batch->fresh()->current_population);
    }

    public function test_flockman_sees_only_records_of_assigned_batches(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        MortalityRecord::factory()->create(['poultry_batch_id' => $batch->id]);
        MortalityRecord::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/mortality-records')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
