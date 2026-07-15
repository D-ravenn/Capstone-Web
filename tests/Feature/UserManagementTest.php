<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_list_users(): void
    {
        $manager = User::factory()->manager()->create();
        User::factory()->count(3)->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_users_can_be_searched_and_filtered(): void
    {
        $manager = User::factory()->manager()->create();
        User::factory()->flockman()->create(['name' => 'Juan Dela Cruz']);
        User::factory()->secretary()->create(['name' => 'Maria Santos']);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/users?search=Juan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Juan Dela Cruz');

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/users?role=secretary')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Maria Santos');
    }

    public function test_manager_created_user_is_active_immediately(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')->postJson('/api/users', [
            'name' => 'New Flockman',
            'email' => 'newflockman@riamelfarm.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'poultry_house_id' => $house->id,
        ]);

        $response->assertCreated()->assertJsonPath('user.is_active', true);
        $this->assertDatabaseCount('approval_requests', 0);
        $this->assertDatabaseHas('house_assignments', [
            'user_id' => $response->json('user.id'),
            'poultry_house_id' => $house->id,
        ]);
    }

    public function test_secretary_created_user_is_inactive_with_pending_request(): void
    {
        $secretary = User::factory()->secretary()->create();
        $house = PoultryHouse::factory()->create();

        $response = $this->actingAs($secretary, 'sanctum')->postJson('/api/users', [
            'name' => 'Pending Worker',
            'email' => 'pending@riamelfarm.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'poultry_house_id' => $house->id,
        ]);

        $response->assertCreated()->assertJsonPath('user.is_active', false);

        $this->assertDatabaseHas('approval_requests', [
            'type' => 'user_registration',
            'status' => 'pending',
            'requested_by' => $secretary->id,
        ]);
    }

    public function test_flockman_cannot_access_user_management(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')->getJson('/api/users')->assertForbidden();
        $this->actingAs($flockman, 'sanctum')->postJson('/api/users', [])->assertForbidden();
    }

    public function test_user_creation_is_validated(): void
    {
        $manager = User::factory()->manager()->create();
        $existing = User::factory()->create();

        $this->actingAs($manager, 'sanctum')->postJson('/api/users', [
            'name' => '',
            'email' => $existing->email,
            'role' => 'invalid-role',
            'password' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'role', 'password']);
    }

    public function test_manager_can_update_user(): void
    {
        $manager = User::factory()->manager()->create();
        $user = User::factory()->flockman()->create();

        $this->actingAs($manager, 'sanctum')->putJson("/api/users/{$user->id}", [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => 'secretary',
        ])->assertOk()
            ->assertJsonPath('user.name', 'Updated Name')
            ->assertJsonPath('user.role', 'secretary');
    }

    public function test_secretary_cannot_update_users(): void
    {
        $secretary = User::factory()->secretary()->create();
        $user = User::factory()->flockman()->create();

        $this->actingAs($secretary, 'sanctum')->putJson("/api/users/{$user->id}", [
            'name' => 'Hacked',
            'email' => $user->email,
            'role' => 'manager',
        ])->assertForbidden();
    }

    public function test_manager_can_deactivate_user_and_tokens_are_revoked(): void
    {
        $manager = User::factory()->manager()->create();
        $user = User::factory()->flockman()->create();
        $user->createToken('mobile');

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/users/{$user->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_manager_cannot_deactivate_own_account(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/users/{$manager->id}/deactivate")
            ->assertUnprocessable();

        $this->assertTrue($manager->fresh()->is_active);
    }

    public function test_manager_can_reactivate_user(): void
    {
        $manager = User::factory()->manager()->create();
        $user = User::factory()->flockman()->inactive()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/users/{$user->id}/reactivate")
            ->assertOk()
            ->assertJsonPath('user.is_active', true);
    }

    public function test_reactivation_is_blocked_while_registration_is_pending(): void
    {
        $manager = User::factory()->manager()->create();
        $request = ApprovalRequest::factory()->create();
        $pendingUser = $request->subjectUser;

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/users/{$pendingUser->id}/reactivate")
            ->assertUnprocessable();

        $this->assertFalse($pendingUser->fresh()->is_active);
    }
}
