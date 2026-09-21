<?php

namespace Tests\Feature;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_inventory_report(): void
    {
        $manager = User::factory()->manager()->create();
        InventoryItem::factory()->count(2)->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/reports/inventory')
            ->assertOk()
            ->assertJsonPath('title', 'Inventory Report')
            ->assertJsonStructure(['summary', 'rows']);
    }

    public function test_manager_report_types_include_financial(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/reports/types')
            ->assertOk()
            ->assertJsonFragment(['key' => 'financial']);
    }

    public function test_secretary_report_types_exclude_financial(): void
    {
        $secretary = User::factory()->secretary()->create();

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/types')
            ->assertOk();

        $keys = collect($response->json('types'))->pluck('key');
        $this->assertFalse($keys->contains('financial'));
    }

    public function test_secretary_can_view_mortality_report(): void
    {
        $secretary = User::factory()->secretary()->create();
        MortalityRecord::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/mortality')
            ->assertOk()
            ->assertJsonPath('summary.incident_count', 1);
    }

    public function test_flockman_cannot_access_reports(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/reports/inventory')
            ->assertForbidden();
    }

    public function test_manager_can_export_pdf(): void
    {
        $manager = User::factory()->manager()->create();
        FeedRecord::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->get('/api/reports/feed/pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_comparative_report_returns_batch_rows(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/reports/comparative')
            ->assertOk()
            ->assertJsonPath('title', 'Comparative Batch Report');
    }
}
