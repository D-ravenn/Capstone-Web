<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\ApprovalRequest;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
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

        $this->actingAs($secretary, 'sanctum')->postJson('/api/users', [
            'name' => 'New Worker',
            'email' => 'worker@example.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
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

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $flockman->id,
            'type' => NotificationType::BatchReminder->value,
        ]);
    }
}
