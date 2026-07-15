<?php

namespace Tests\Feature;

use App\Models\MortalityRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MortalityAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_runs_ai_analysis_on_mortality_record(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = \App\Models\PoultryBatch::factory()->create();
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $create = $this->actingAs($flockman, 'sanctum')->post('/api/mortality-records', [
            'poultry_batch_id' => $batch->id,
            'death_count' => 3,
            'cause' => 'Heat stress',
            'record_date' => now()->toDateString(),
            'photos' => [UploadedFile::fake()->image('bird.jpg')],
        ], ['Accept' => 'application/json']);

        $recordId = $create->json('record.id');

        $response = $this->actingAs($manager, 'sanctum')
            ->postJson("/api/mortality-records/{$recordId}/analyze");

        $response->assertCreated()
            ->assertJsonStructure([
                'analysis' => [
                    'disclaimer',
                    'recommendations',
                    'confidence_score',
                    'risk_level',
                    'trend_indicator',
                ],
            ])
            ->assertJsonPath('analysis.disclaimer', \App\Models\MortalityAnalysis::DISCLAIMER);
    }

    public function test_analysis_does_not_require_photo_evidence(): void
    {
        $manager = User::factory()->manager()->create();
        $record = MortalityRecord::factory()->create(['cause' => 'Unknown']);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/mortality-records/{$record->id}/analyze")
            ->assertCreated()
            ->assertJsonStructure(['analysis' => ['disclaimer', 'recommendations']]);
    }

    public function test_secretary_can_view_analysis(): void
    {
        $secretary = User::factory()->secretary()->create();
        $record = MortalityRecord::factory()->create();
        \App\Models\MortalityAnalysis::factory()->create([
            'mortality_record_id' => $record->id,
        ]);

        $this->actingAs($secretary, 'sanctum')
            ->getJson("/api/mortality-records/{$record->id}/analysis")
            ->assertOk()
            ->assertJsonPath('analysis.disclaimer', \App\Models\MortalityAnalysis::DISCLAIMER);
    }

    public function test_flockman_cannot_run_analysis(): void
    {
        $flockman = User::factory()->flockman()->create();
        $record = MortalityRecord::factory()->create();

        $this->actingAs($flockman, 'sanctum')
            ->postJson("/api/mortality-records/{$record->id}/analyze")
            ->assertForbidden();
    }

    public function test_cannot_analyze_twice(): void
    {
        $manager = User::factory()->manager()->create();
        $record = MortalityRecord::factory()->create();
        $image = $record->images()->create([
            'image_path' => 'mortality/2026/07/test.jpg',
            'original_name' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'uploaded_by' => $manager->id,
        ]);

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/mortality-records/{$record->id}/analyze", [
                'mortality_record_image_id' => $image->id,
            ])
            ->assertCreated();

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/mortality-records/{$record->id}/analyze")
            ->assertUnprocessable();
    }
}
