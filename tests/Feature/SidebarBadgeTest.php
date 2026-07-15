<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\User;
use App\Models\Visitor;
use App\Services\SidebarBadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_shows_unread_counts_on_related_modules(): void
    {
        $manager = User::factory()->manager()->create();

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalityAlert,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MissingMedicine,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::LowStock,
        ]);
        AppNotification::factory()->read()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::VisitorCheckIn,
        ]);

        $response = $this->actingAs($manager)
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('nav-badge', false);
        $response->assertSee('aria-label="Notifications, 3 pending"', false);
        $response->assertSee('aria-label="Mortality Records, 1 pending"', false);
        $response->assertSee('aria-label="Medicine Records, 1 pending"', false);
        $response->assertSee('aria-label="Inventory, 1 pending"', false);
        $response->assertDontSee('aria-label="Visitors (QR), 1 pending"', false);
    }

    public function test_sidebar_badge_service_groups_unread_by_module(): void
    {
        $manager = User::factory()->manager()->create();

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::VisitorOverstay,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::ApprovalRequest,
        ]);

        $counts = app(SidebarBadgeService::class)->unreadCountsFor($manager);

        $this->assertSame(2, $counts['notifications']);
        $this->assertSame(1, $counts['visitors']);
        $this->assertSame(1, $counts['users']);
        $this->assertSame(0, $counts['mortality']);
    }

    public function test_sidebar_badge_includes_checked_in_visitors(): void
    {
        $manager = User::factory()->manager()->create();
        Visitor::factory()->create(['qr_code' => 'V-TEST-IN-001']);
        Visitor::factory()->create(['qr_code' => 'V-TEST-IN-002']);
        Visitor::factory()->checkedOut()->create(['qr_code' => 'V-TEST-OUT-001']);

        $counts = app(SidebarBadgeService::class)->unreadCountsFor($manager);

        $this->assertSame(2, $counts['visitors']);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Visitors (QR), 2 pending"', false);
    }

    public function test_marking_all_read_clears_sidebar_badges(): void
    {
        $manager = User::factory()->manager()->create();
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalitySpike,
        ]);

        $this->actingAs($manager)
            ->patch(route('web.notifications.read-all'))
            ->assertRedirect();

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('aria-label="Notifications, 1 pending"', false);
    }
}
