<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_their_notifications(): void
    {
        $user = User::factory()->manager()->create();
        AppNotification::factory()->create(['user_id' => $user->id]);
        AppNotification::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_unread_count_endpoint(): void
    {
        $user = User::factory()->manager()->create();
        AppNotification::factory()->create(['user_id' => $user->id]);
        AppNotification::factory()->read()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_mark_notification_as_read(): void
    {
        $user = User::factory()->manager()->create();
        $notification = AppNotification::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('notification.is_read', true);
    }

    public function test_secretary_registration_notifies_manager(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $house = PoultryHouse::factory()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/users', [
            'name' => 'New Worker',
            'email' => 'worker@example.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'poultry_house_id' => $house->id,
        ])->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $manager->id,
            'type' => NotificationType::ApprovalRequest->value,
        ]);
    }

    public function test_low_stock_creates_notification_after_stock_out(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $item = InventoryItem::factory()->create([
            'current_stock' => 6,
            'reorder_level' => 5,
        ]);

        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", [
                'quantity' => 2,
            ])->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $manager->id,
            'type' => NotificationType::LowStock->value,
        ]);
    }

    public function test_batch_reminder_created_for_flockman_without_feed_today(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $flockman->id,
            'type' => NotificationType::BatchReminder->value,
        ]);
    }

    public function test_notification_list_and_unread_count_are_read_only(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        AppNotification::factory()->create(['user_id' => $manager->id]);

        $before = AppNotification::query()->count();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk();
        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertSame($before, AppNotification::query()->count());
        $this->assertDatabaseMissing('notifications', [
            'type' => NotificationType::MissingFeed->value,
            'poultry_batch_id' => $batch->id,
        ]);
    }

    public function test_can_filter_notifications_by_read_status(): void
    {
        $user = User::factory()->manager()->create();
        AppNotification::factory()->create(['user_id' => $user->id]);
        AppNotification::factory()->read()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications?status=read')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_read', true);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications?status=unread')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_read', false);
    }

    public function test_mark_all_as_read_returns_ids_and_supports_undo(): void
    {
        $user = User::factory()->manager()->create();
        $first = AppNotification::factory()->create(['user_id' => $user->id]);
        $second = AppNotification::factory()->create(['user_id' => $user->id]);
        AppNotification::factory()->read()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/notifications/read-all')
            ->assertOk();

        $ids = $response->json('ids');
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $ids);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/notifications/unread', ['ids' => $ids])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $first->id,
            'read_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $second->id,
            'read_at' => null,
        ]);
    }

    public function test_low_stock_notification_includes_inventory_item_id(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $item = InventoryItem::factory()->create([
            'current_stock' => 6,
            'reorder_level' => 5,
        ]);

        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", [
                'quantity' => 2,
            ])->assertOk();

        $notification = AppNotification::query()
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::LowStock->value)
            ->first();

        $this->assertNotNull($notification);
        $this->assertSame($item->id, data_get($notification->data, 'inventory_item_id'));
    }
}
