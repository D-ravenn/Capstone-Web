<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    use RefreshDatabase;

    private function sampleSignature(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FABJADveWkH6aAAAAAElFTkSuQmCC';
    }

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
            'signature' => $this->sampleSignature(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('visitor.visitor_name', 'Juan Dela Cruz')
            ->assertJsonPath('visitor.is_checked_in', true);

        $this->assertNotEmpty($response->json('visitor.qr_code'));
        $this->assertNotEmpty($response->json('visitor.signature_url'));
        $this->assertDatabaseHas('visitors', [
            'visitor_name' => 'Juan Dela Cruz',
        ]);
        $this->assertNotNull(Visitor::where('visitor_name', 'Juan Dela Cruz')->value('signature_path'));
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

    public function test_visitors_index_shows_checkout_only_for_checked_in(): void
    {
        $manager = User::factory()->manager()->create();
        $checkedIn = Visitor::factory()->create(['visitor_name' => 'Still Inside']);
        $checkedOut = Visitor::factory()->checkedOut()->create(['visitor_name' => 'Already Left']);

        $response = $this->actingAs($manager)
            ->get(route('web.visitors.index'));

        $response->assertOk();
        $response->assertSee('Still Inside');
        $response->assertSee('Already Left');
        $response->assertSee('Checkout', false);
        $response->assertSee(
            'action="'.route('web.visitors.check-out', $checkedIn).'"',
            false
        );
        $response->assertDontSee(
            'action="'.route('web.visitors.check-out', $checkedOut).'"',
            false
        );
    }

    public function test_web_manager_can_check_out_visitor_from_list(): void
    {
        $manager = User::factory()->manager()->create();
        $visitor = Visitor::factory()->create();

        $this->actingAs($manager)
            ->patch(route('web.visitors.check-out', $visitor))
            ->assertRedirect();

        $this->assertNotNull($visitor->fresh()->time_out);
    }

    public function test_sanitation_checklist_is_required(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/visitors', [
            'visitor_name' => 'Test Visitor',
            'purpose' => 'Delivery',
            'visit_date' => now()->toDateString(),
            'time_in' => '09:00',
            'signature' => $this->sampleSignature(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('sanitation_checklist');
    }

    public function test_signature_is_required(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/visitors', [
            'visitor_name' => 'Test Visitor',
            'purpose' => 'Delivery',
            'visit_date' => now()->toDateString(),
            'time_in' => '09:00',
            'sanitation_checklist' => [
                'foot_bath_completed' => true,
                'hands_sanitized' => true,
                'protective_gear_worn' => true,
                'vehicle_disinfected' => true,
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('signature');
    }
}
