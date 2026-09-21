<?php

namespace Tests\Feature;

use App\Enums\NotificationPriority;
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
            'type' => NotificationType::MissingFeed,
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
        $response->assertSee('aria-label="Notifications, 3 active unread alerts require attention"', false);
        $response->assertSee('aria-label="Mortality Records, 1 mortality alert requiring attention"', false);
        $response->assertSee('aria-label="Feed Records, 1 feed record requiring attention"', false);
        $response->assertSee('aria-label="Inventory, 1 inventory item needs restocking"', false);
        $response->assertDontSee('aria-label="Visitors (QR), 1 visitor', false);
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
            ->assertSee('aria-label="Visitors (QR), 2 visitors currently checked in"', false);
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
            ->assertDontSee('aria-label="Notifications, 1 active unread alert requires attention"', false);
    }

    public function test_informational_notifications_do_not_inflate_prominent_badge(): void
    {
        $manager = User::factory()->manager()->create();

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::VisitorCheckIn,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MissingMedicine,
            'priority' => NotificationPriority::Informational,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalityAlert,
        ]);

        $counts = app(SidebarBadgeService::class)->unreadCountsFor($manager);

        $this->assertSame(1, $counts['notifications']);
        $this->assertSame(1, $counts['mortality']);
        $this->assertSame(0, $counts['medicine']);
        $this->assertSame(0, $counts['visitors']);
    }

    public function test_api_badges_endpoint_returns_module_counts(): void
    {
        $manager = User::factory()->manager()->create();

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalityAlert,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::LowStock,
        ]);
        Visitor::factory()->create(['qr_code' => 'V-API-IN-001']);

        $notificationCountBefore = AppNotification::query()->count();

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications/badges');

        $response->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('badges.notifications', 2)
            ->assertJsonPath('badges.mortality', 1)
            ->assertJsonPath('badges.inventory', 1)
            ->assertJsonPath('badges.visitors', 1)
            ->assertJsonPath('formatted.notifications', '2');

        $this->assertSame($notificationCountBefore, AppNotification::query()->count());
    }

    public function test_repeated_badge_requests_return_stable_counts_without_creating_alerts(): void
    {
        $manager = User::factory()->manager()->create();
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalityAlert,
        ]);
        $checkedInAt = now()->subHours(8);
        Visitor::factory()->create([
            'qr_code' => 'V-STABLE-001',
            'visit_date' => $checkedInAt->toDateString(),
            'time_in' => $checkedInAt->format('H:i:s'),
        ]);

        $before = AppNotification::query()->count();
        $first = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications/badges')
            ->assertOk()
            ->json();
        $second = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications/badges')
            ->assertOk()
            ->json();

        $this->assertSame($first, $second);
        $this->assertSame($before, AppNotification::query()->count());
        $this->assertSame(1, $first['unread_count']);
    }
}
