<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end smoke checks across major API modules.
 */
class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_manager_workflow_endpoints_respond(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')->getJson('/api/dashboard')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/users')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/poultry-houses')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/poultry-batches')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/inventory-items')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/feed-records')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/medicine-records')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/mortality-records')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/farm-observations')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/visitors')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/reports/types')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/notifications')->assertOk();
    }

    public function test_flockman_can_access_monitoring_and_dashboard(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')->getJson('/api/dashboard')->assertOk();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/my-batches')->assertOk();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/feed-records')->assertOk();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/mortality-records')->assertOk();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/farm-observations')->assertOk();

        $this->actingAs($flockman, 'sanctum')->getJson('/api/users')->assertForbidden();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/reports/inventory')->assertForbidden();
        $this->actingAs($flockman, 'sanctum')->getJson('/api/visitors')->assertForbidden();
    }

    public function test_secretary_can_access_operational_modules(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')->getJson('/api/dashboard')->assertOk();
        $this->actingAs($secretary, 'sanctum')->getJson('/api/users')->assertOk();
        $this->actingAs($secretary, 'sanctum')->getJson('/api/inventory-items')->assertOk();
        $this->actingAs($secretary, 'sanctum')->getJson('/api/reports/mortality')->assertOk();
        $this->actingAs($secretary, 'sanctum')->getJson('/api/visitors')->assertOk();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson('/api/approval-requests/1/approve')
            ->assertNotFound();
    }
}
