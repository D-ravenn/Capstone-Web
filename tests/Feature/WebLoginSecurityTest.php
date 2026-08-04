<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WebLoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_sign_in_via_web_login_form(): void
    {
        $manager = User::factory()->manager()->create();

        $this->post(route('login.submit'), [
            'email' => $manager->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($manager);
    }

    public function test_web_login_uses_generic_error_for_invalid_credentials(): void
    {
        $user = User::factory()->manager()->create();

        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'The email or password you entered is incorrect. Please try again.',
            ]);

        $this->assertGuest();
    }

    public function test_web_login_locks_out_after_repeated_failures(): void
    {
        config([
            'riamel.login.max_attempts_per_email' => 3,
            'riamel.login.max_attempts_per_ip' => 10,
            'riamel.login.lockout_seconds' => 900,
        ]);

        $user = User::factory()->manager()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => AuditAction::LoginFailed->value]);
    }

    public function test_web_login_regenerates_session_id(): void
    {
        $manager = User::factory()->manager()->create();

        $this->get(route('login'));
        $oldSessionId = session()->getId();

        $this->post(route('login.submit'), [
            'email' => $manager->email,
            'password' => 'password',
        ]);

        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_logout_invalidates_server_session(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post(route('logout'));

        $this->assertGuest();
    }

    public function test_dev_quick_login_is_hidden_when_disabled(): void
    {
        config(['riamel.dev_quick_login' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Development Quick Login');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Development Quick Login');
    }

    public function test_dev_quick_login_returns_not_found_when_disabled(): void
    {
        config(['riamel.dev_quick_login' => false]);

        $this->post(route('dev.quick-login', 'manager'))->assertNotFound();
    }

    public function test_dev_quick_login_signs_in_manager_when_enabled(): void
    {
        config(['riamel.dev_quick_login' => true]);

        $manager = User::factory()->manager()->create([
            'email' => 'manager@riameldemo.test',
        ]);

        $this->post(route('dev.quick-login', 'manager'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($manager);
    }

    public function test_dev_quick_login_signs_in_secretary_when_enabled(): void
    {
        config(['riamel.dev_quick_login' => true]);

        $secretary = User::factory()->secretary()->create([
            'email' => 'secretary@riameldemo.test',
        ]);

        $this->post(route('dev.quick-login', 'secretary'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($secretary);
    }

    public function test_login_page_shows_dev_quick_login_when_enabled(): void
    {
        config(['riamel.dev_quick_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Development Quick Login')
            ->assertSee('Manager')
            ->assertSee('Secretary');
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('login:ip:'.sha1('127.0.0.1'));
        parent::tearDown();
    }
}
