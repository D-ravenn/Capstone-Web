<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretary_registers_visitor_with_qr_code(): void
    {
        $secretary = User::factory()->secretary()->create();

        $response = $this->actingAs($secretary, 'sanctum')->postJson('/api/visitors', [
            'visitor_name' => 'Juan Dela Cruz',
            'vehicle_info' => 'ABC-1234',
            'purpose' => 'Feed delivery',
            'visit_date' => now()->toDateString(),
            'time_in' => '08:30',
            'sanitation_checklist' => [
                'foot_bath_completed' => true,
                'hands_sanitized' => true,
                'protective_gear_worn' => true,
                'vehicle_disinfected' => true,
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('visitor.visitor_name', 'Juan Dela Cruz')
            ->assertJsonPath('visitor.is_checked_in', true);

        $this->assertNotEmpty($response->json('visitor.qr_code'));
    }

    public function test_flockman_cannot_manage_visitors(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/visitors')
            ->assertForbidden();

        $this->actingAs($flockman, 'sanctum')
            ->postJson('/api/visitors', [])
            ->assertForbidden();
    }

    public function test_manager_can_check_out_visitor(): void
    {
        $manager = User::factory()->manager()->create();
        $visitor = Visitor::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/visitors/{$visitor->id}/check-out", ['time_out' => '16:00'])
            ->assertOk()
            ->assertJsonPath('visitor.time_out', '16:00')
            ->assertJsonPath('visitor.is_checked_in', false);
    }

    public function test_cannot_check_out_twice(): void
    {
        $manager = User::factory()->manager()->create();
        $visitor = Visitor::factory()->checkedOut()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/visitors/{$visitor->id}/check-out")
            ->assertStatus(422);
    }

    public function test_sanitation_checklist_is_required(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/visitors', [
            'visitor_name' => 'Test Visitor',
            'purpose' => 'Delivery',
            'visit_date' => now()->toDateString(),
            'time_in' => '09:00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('sanitation_checklist');
    }
}
