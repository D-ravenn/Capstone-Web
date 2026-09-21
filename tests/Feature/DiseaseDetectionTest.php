<?php

namespace Tests\Feature;

use App\Enums\DiseaseDetectionStatus;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\DiseaseDetection;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiseaseDetectionTest extends TestCase
{
    use RefreshDatabase;

    private function fakePredictResponse(
        string $label = 'cocci',
        float $confidence = 87.5,
    ): array {
        return [
            'label' => $label,
            'confidence' => $confidence,
            'probabilities' => [
                'cocci' => $label === 'cocci' ? $confidence : 4.0,
                'healthy' => $label === 'healthy' ? $confidence : 5.0,
                'ncd' => $label === 'ncd' ? $confidence : 3.5,
                'salmo' => $label === 'salmo' ? $confidence : 4.0,
            ],
            'model_version' => 'v1.0-test',
        ];
    }

    public function test_manager_can_submit_screening_via_api(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse(), 200),
        ]);

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'poultry_batch_id' => $batch->id,
            'image' => UploadedFile::fake()->image('droppings.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('detection.status', 'completed')
            ->assertJsonPath('detection.predicted_label', 'cocci')
            ->assertJsonPath('detection.disclaimer', DiseaseDetection::DISCLAIMER);

        $this->assertDatabaseHas('disease_detections', [
            'predicted_label' => 'cocci',
            'status' => 'completed',
            'uploaded_by' => $manager->id,
        ]);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/predict'));
    }

    public function test_service_down_marks_detection_failed(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response(['detail' => 'down'], 503),
        ]);

        $manager = User::factory()->manager()->create();

        $response = $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->image('bird.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('detection.status', 'failed');

        $this->assertDatabaseHas('disease_detections', [
            'status' => 'failed',
            'predicted_label' => null,
        ]);
    }

    public function test_non_healthy_high_confidence_notifies_managers(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('ncd', 90.0), 200),
        ]);

        $manager = User::factory()->manager()->create();
        User::factory()->secretary()->create();

        $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->image('sick.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertTrue(
            AppNotification::query()
                ->where('type', NotificationType::DiseaseScreeningAlert->value)
                ->exists()
        );
    }

    public function test_healthy_result_does_not_notify(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('healthy', 92.0), 200),
        ]);

        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->image('ok.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(
            0,
            AppNotification::query()
                ->where('type', NotificationType::DiseaseScreeningAlert->value)
                ->count()
        );
    }

    public function test_low_confidence_non_healthy_does_not_notify(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('salmo', 55.0), 200),
        ]);

        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->image('unclear.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(
            0,
            AppNotification::query()
                ->where('type', NotificationType::DiseaseScreeningAlert->value)
                ->count()
        );
    }

    public function test_flockman_can_submit_via_api(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('healthy', 80.0), 200),
        ]);

        $batch = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $this->actingAs($flockman, 'sanctum')->post('/api/disease-detections', [
            'poultry_batch_id' => $batch->id,
            'image' => UploadedFile::fake()->image('field.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('detection.status', 'completed');
    }

    public function test_rejects_invalid_mime(): void
    {
        Storage::fake('public');
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_web_manager_can_view_index_and_create(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse(), 200),
        ]);

        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get(route('web.disease-detection.index'))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('web.disease-detection.create'))
            ->assertOk();

        $response = $this->actingAs($manager)->post(route('web.disease-detection.store'), [
            'image' => UploadedFile::fake()->image('web.jpg'),
        ]);

        $detection = DiseaseDetection::query()->first();
        $this->assertNotNull($detection);
        $response->assertRedirect(route('web.disease-detection.show', $detection));
        $this->assertSame(DiseaseDetectionStatus::Completed, $detection->status);
    }

    public function test_web_flockman_is_blocked(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman)
            ->get(route('web.disease-detection.index'))
            ->assertRedirect(route('login'));
    }

    public function test_retry_re_runs_inference(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::sequence()
                ->push(['detail' => 'down'], 503)
                ->push($this->fakePredictResponse('healthy', 88.0), 200),
        ]);

        $manager = User::factory()->manager()->create();

        $create = $this->actingAs($manager, 'sanctum')->post('/api/disease-detections', [
            'image' => UploadedFile::fake()->image('retry.jpg'),
        ], ['Accept' => 'application/json']);

        $id = $create->json('detection.id');
        $this->assertSame('failed', $create->json('detection.status'));

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/disease-detections/{$id}/retry")
            ->assertOk()
            ->assertJsonPath('detection.status', 'completed')
            ->assertJsonPath('detection.predicted_label', 'healthy');
    }

    private function seedScreening(User $uploader, PoultryBatch $batch, string $label = 'healthy'): DiseaseDetection
    {
        return DiseaseDetection::query()->create([
            'poultry_house_id' => $batch->poultry_house_id,
            'poultry_batch_id' => $batch->id,
            'uploaded_by' => $uploader->id,
            'image_path' => 'disease-detections/test.jpg',
            'original_name' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 100,
            'status' => DiseaseDetectionStatus::Completed,
            'predicted_label' => $label,
            'confidence' => 80,
            'probabilities' => ['healthy' => 80, 'cocci' => 5, 'ncd' => 5, 'salmo' => 10],
            'model_version' => 'v1.0-test',
            'advisory_notes' => 'Test advisory',
            'disclaimer' => DiseaseDetection::DISCLAIMER,
        ]);
    }

    public function test_manager_index_returns_screenings_across_houses(): void
    {
        $manager = User::factory()->manager()->create();
        $batchA = PoultryBatch::factory()->create();
        $batchB = PoultryBatch::factory()->create();
        $screeningA = $this->seedScreening($manager, $batchA, 'healthy');
        $screeningB = $this->seedScreening($manager, $batchB, 'cocci');

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/disease-detections')
            ->assertOk();

        $ids = collect($response->json('detections'))->pluck('id');
        $this->assertTrue($ids->contains($screeningA->id));
        $this->assertTrue($ids->contains($screeningB->id));
    }

    public function test_secretary_index_returns_screenings_across_houses(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $batchA = PoultryBatch::factory()->create();
        $batchB = PoultryBatch::factory()->create();
        $screeningA = $this->seedScreening($manager, $batchA);
        $screeningB = $this->seedScreening($manager, $batchB);

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/disease-detections')
            ->assertOk();

        $ids = collect($response->json('detections'))->pluck('id');
        $this->assertTrue($ids->contains($screeningA->id));
        $this->assertTrue($ids->contains($screeningB->id));
    }

    public function test_flockman_index_only_returns_assigned_house_screenings(): void
    {
        $manager = User::factory()->manager()->create();
        $batchA = PoultryBatch::factory()->create();
        $batchB = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $batchA->poultryHouse->flockmen()->sync([$flockman->id]);

        $screeningA = $this->seedScreening($manager, $batchA, 'healthy');
        $screeningB = $this->seedScreening($manager, $batchB, 'cocci');

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections')
            ->assertOk();

        $ids = collect($response->json('detections'))->pluck('id');
        $this->assertTrue($ids->contains($screeningA->id));
        $this->assertFalse($ids->contains($screeningB->id));
        $this->assertSame(1, $response->json('meta.total'));
    }

    public function test_flockman_cannot_bypass_scope_with_batch_or_house_filters(): void
    {
        $manager = User::factory()->manager()->create();
        $batchA = PoultryBatch::factory()->create();
        $batchB = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $batchA->poultryHouse->flockmen()->sync([$flockman->id]);

        $this->seedScreening($manager, $batchA);
        $screeningB = $this->seedScreening($manager, $batchB, 'ncd');

        $byBatch = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections?poultry_batch_id='.$batchB->id)
            ->assertOk();

        $this->assertSame([], $byBatch->json('detections'));
        $this->assertSame(0, $byBatch->json('meta.total'));

        $byHouse = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections?poultry_house_id='.$batchB->poultry_house_id)
            ->assertOk();

        $this->assertSame([], $byHouse->json('detections'));
        $this->assertFalse(
            collect($byHouse->json('detections'))->pluck('id')->contains($screeningB->id)
        );
    }

    public function test_flockman_with_no_assignments_gets_empty_index(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $this->seedScreening($manager, $batch);

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections')
            ->assertOk()
            ->assertJsonPath('detections', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_flockman_cannot_show_or_retry_unassigned_screening(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('healthy', 88.0), 200),
        ]);

        $manager = User::factory()->manager()->create();
        $batchA = PoultryBatch::factory()->create();
        $batchB = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $batchA->poultryHouse->flockmen()->sync([$flockman->id]);

        $allowed = $this->seedScreening($manager, $batchA);
        $denied = $this->seedScreening($manager, $batchB, 'cocci');

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections/'.$allowed->id)
            ->assertOk()
            ->assertJsonPath('detection.id', $allowed->id);

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/disease-detections/'.$denied->id)
            ->assertForbidden();

        $this->actingAs($flockman, 'sanctum')
            ->postJson('/api/disease-detections/'.$denied->id.'/retry')
            ->assertForbidden();
    }

    public function test_flockman_cannot_create_for_unassigned_batch(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/predict' => Http::response($this->fakePredictResponse('healthy', 80.0), 200),
        ]);

        $batch = PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')->post('/api/disease-detections', [
            'poultry_batch_id' => $batch->id,
            'image' => UploadedFile::fake()->image('field.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['poultry_batch_id']);
    }
}
