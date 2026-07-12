<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'active', 'role:manager'])
            ->get('/api/_test/manager-only', fn () => response()->json(['ok' => true]));
    }

    public function test_manager_can_access_manager_route(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/_test/manager-only')
            ->assertOk();
    }

    public function test_flockman_cannot_access_manager_route(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/_test/manager-only')
            ->assertForbidden();
    }

    public function test_deactivated_user_is_blocked_by_active_middleware(): void
    {
        $manager = User::factory()->manager()->inactive()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/_test/manager-only')
            ->assertForbidden();
    }
}
