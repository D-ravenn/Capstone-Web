<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_all_requests(): void
    {
        $manager = User::factory()->manager()->create();
        ApprovalRequest::factory()->count(2)->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/approval-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_secretary_sees_only_own_requests(): void
    {
        $secretary = User::factory()->secretary()->create();
        ApprovalRequest::factory()->create(['requested_by' => $secretary->id]);
        ApprovalRequest::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/approval-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_approving_registration_activates_the_account(): void
    {
        $manager = User::factory()->manager()->create();
        $request = ApprovalRequest::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/approve")
            ->assertOk()
            ->assertJsonPath('request.status', 'approved');

        $this->assertTrue($request->subjectUser->fresh()->is_active);
    }

    public function test_approved_user_can_login(): void
    {
        $manager = User::factory()->manager()->create();
        $request = ApprovalRequest::factory()->create();
        $worker = $request->subjectUser;

        // Before approval the account is blocked at login.
        $this->postJson('/api/login', [
            'email' => $worker->email,
            'password' => 'password',
        ])->assertUnprocessable();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/approve")
            ->assertOk();

        $this->postJson('/api/login', [
            'email' => $worker->email,
            'password' => 'password',
        ])->assertOk();
    }

    public function test_rejecting_keeps_the_account_inactive(): void
    {
        $manager = User::factory()->manager()->create();
        $request = ApprovalRequest::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/reject", [
                'remarks' => 'Not an employee of the farm.',
            ])
            ->assertOk()
            ->assertJsonPath('request.status', 'rejected')
            ->assertJsonPath('request.remarks', 'Not an employee of the farm.');

        $this->assertFalse($request->subjectUser->fresh()->is_active);
    }

    public function test_reviewed_request_cannot_be_reviewed_again(): void
    {
        $manager = User::factory()->manager()->create();
        $request = ApprovalRequest::factory()->approved()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/approve")
            ->assertUnprocessable();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/reject")
            ->assertUnprocessable();
    }

    public function test_secretary_cannot_approve_or_reject(): void
    {
        $secretary = User::factory()->secretary()->create();
        $request = ApprovalRequest::factory()->create(['requested_by' => $secretary->id]);

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/approve")
            ->assertForbidden();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/approval-requests/{$request->id}/reject")
            ->assertForbidden();
    }
}
