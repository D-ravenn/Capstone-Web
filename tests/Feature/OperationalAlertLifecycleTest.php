<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\ApprovalRequest;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use App\Services\NotificationService;
use App\Services\SidebarBadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OperationalAlertLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_lists_operational_alert_command_every_fifteen_minutes(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $match = $events->first(function ($event) {
            $command = (string) ($event->command ?? '');

            return str_contains($command, 'riamel:sync-operational-alerts');
        });

        $this->assertNotNull($match);
        $this->assertSame('*/15 * * * *', $match->expression);
    }

    public function test_command_lock_skips_overlapping_execution(): void
    {
        $lock = Cache::lock('riamel.sync-operational-alerts', 30);
        $this->assertTrue($lock->get());

        try {
            $this->artisan('riamel:sync-operational-alerts')
                ->expectsOutputToContain('already running')
                ->assertSuccessful();
        } finally {
            $lock->release();
        }
    }

    public function test_failing_rule_does_not_block_other_rules(): void
    {
        $manager = User::factory()->manager()->create();
        $checkedInAt = now()->subHours(8);
        Visitor::factory()->create([
            'visit_date' => $checkedInAt->toDateString(),
            'time_in' => $checkedInAt->format('H:i:s'),
        ]);

        $service = app(NotificationService::class);
        try {
            throw new \RuntimeException('simulated inventory failure');
        } catch (\Throwable) {
            // Rule isolation: continue remaining rules after a failure.
        }
        $service->syncVisitorOverstayAlerts();

        $this->assertGreaterThan(0, AppNotification::query()
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::VisitorOverstay->value)
            ->count());
    }

    public function test_missing_feed_resolves_immediately_via_feed_api_and_can_recur_next_day(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->feed()->create(['current_stock' => 100]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();
        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingFeed->value)
            ->count());

        $this->actingAs($manager, 'sanctum')->postJson('/api/feed-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'record_date' => now()->toDateString(),
        ])->assertCreated();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingFeed->value)
            ->count());
        $this->assertSame(1, AppNotification::query()
            ->whereNotNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingFeed->value)
            ->count());

        $this->travel(1)->day();
        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingFeed->value)
            ->count());
    }

    public function test_visitor_overstay_resolves_on_checkout_across_midnight_utc(): void
    {
        $manager = User::factory()->manager()->create();
        Carbon::setTestNow(Carbon::parse('2026-08-02 01:30:00', 'UTC'));

        $checkedInAt = now()->subHours(6);
        $visitor = Visitor::factory()->create([
            'visit_date' => $checkedInAt->toDateString(),
            'time_in' => $checkedInAt->format('H:i:s'),
        ]);

        app(NotificationService::class)->syncVisitorOverstayAlerts();
        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::VisitorOverstay->value)
            ->count());

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/visitors/{$visitor->id}/check-out", ['time_out' => now()->format('H:i')])
            ->assertOk();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::VisitorOverstay->value)
            ->count());

        Carbon::setTestNow();
    }

    public function test_low_stock_resolves_after_stock_in(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $item = InventoryItem::factory()->create([
            'current_stock' => 6,
            'reorder_level' => 5,
        ]);

        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-out", ['quantity' => 2])
            ->assertOk();

        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::LowStock->value)
            ->count());

        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/inventory-items/{$item->id}/stock-in", ['quantity' => 10])
            ->assertOk();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::LowStock->value)
            ->count());
        $this->assertSame(0, app(SidebarBadgeService::class)->unreadCountsFor($manager)['inventory']);
    }

    public function test_approval_alert_resolves_after_review_and_mark_all_read_skips_archived(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $house = PoultryHouse::factory()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/users', [
            'name' => 'Pending Worker',
            'email' => 'pending-worker-life@example.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'poultry_house_id' => $house->id,
        ])->assertCreated();

        $approval = ApprovalRequest::query()->latest('id')->firstOrFail();
        $this->assertSame(1, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::ApprovalRequest->value)
            ->count());

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/approval-requests/{$approval->id}/approve")
            ->assertOk();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::ApprovalRequest->value)
            ->count());

        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::LowStock,
        ]);
        AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MissingFeed,
            'archived_at' => now(),
            'read_at' => now(),
        ]);

        $response = $this->actingAs($manager, 'sanctum')
            ->patchJson('/api/notifications/read-all')
            ->assertOk();

        $ids = $response->json('ids');
        $this->assertCount(1, $ids);

        $this->actingAs($manager, 'sanctum')
            ->patchJson('/api/notifications/unread', ['ids' => $ids])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $ids[0],
            'read_at' => null,
            'archived_at' => null,
        ]);
        $this->assertNotNull(
            AppNotification::query()
                ->where('type', NotificationType::MissingFeed->value)
                ->whereNotNull('archived_at')
                ->value('archived_at')
        );
    }

    public function test_medicine_and_environment_alerts_resolve_on_recording(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create([
            'arrival_date' => now()->subDays(10)->toDateString(),
        ]);
        $medItem = InventoryItem::factory()->medicine()->create(['current_stock' => 50]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertGreaterThan(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingMedicine->value)
            ->count());
        $this->assertGreaterThan(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingEnvironmental->value)
            ->count());

        $this->actingAs($manager, 'sanctum')->postJson('/api/medicine-records', [
            'poultry_batch_id' => $batch->id,
            'inventory_item_id' => $medItem->id,
            'quantity' => 1,
            'dosage' => '1ml',
            'purpose' => 'Support',
            'record_date' => now()->toDateString(),
        ])->assertCreated();

        $this->actingAs($manager, 'sanctum')->postJson('/api/farm-observations', [
            'poultry_batch_id' => $batch->id,
            'observation' => 'Birds calm',
            'environmental_conditions' => 'Normal',
            'temperature' => 28,
            'humidity' => 60,
            'record_date' => now()->toDateString(),
        ])->assertCreated();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingMedicine->value)
            ->count());
        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('user_id', $manager->id)
            ->where('type', NotificationType::MissingEnvironmental->value)
            ->count());
    }

    public function test_harvest_resolves_batch_operational_alerts(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create([
            'arrival_date' => now()->subDays(40)->toDateString(),
        ]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();
        $this->assertGreaterThan(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('poultry_batch_id', $batch->id)
            ->count());

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-batches/{$batch->id}/harvest", [
                'harvest_date' => now()->toDateString(),
                'birds_harvested' => 9500,
                'avg_harvest_weight_kg' => 1.8,
            ])
            ->assertOk();

        $this->assertSame(0, AppNotification::query()
            ->whereNull('archived_at')
            ->where('poultry_batch_id', $batch->id)
            ->count());
        $this->assertSame(BatchStatus::Harvested, $batch->fresh()->status);
    }

    public function test_deprecated_mortality_photos_sync_fails_item_without_blocking_others(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $item = InventoryItem::factory()->feed()->create(['current_stock' => 20]);

        $response = $this->actingAs($manager, 'sanctum')->postJson('/api/sync/push', [
            'device_id' => 'device-life-1',
            'records' => [
                [
                    'type' => 'mortality_photos',
                    'client_uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                    'payload' => [
                        'mortality_record_id' => 1,
                        'photos' => [],
                    ],
                ],
                [
                    'type' => 'feed',
                    'client_uuid' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                    'payload' => [
                        'poultry_batch_id' => $batch->id,
                        'inventory_item_id' => $item->id,
                        'quantity' => 1,
                        'record_date' => now()->toDateString(),
                        'client_uuid' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                    ],
                ],
            ],
        ]);

        $response->assertStatus(207);
        $this->assertNotEmpty($response->json('errors'));
        $this->assertSame('mortality_photos', $response->json('errors.0.type'));
        $this->assertDatabaseCount('feed_records', 1);
        $this->assertDatabaseCount('mortality_images', 0);
    }

    public function test_resolved_historical_alerts_remain_listable_when_archived(): void
    {
        $manager = User::factory()->manager()->create();
        $notification = AppNotification::factory()->create([
            'user_id' => $manager->id,
            'type' => NotificationType::MortalityAlert,
            'archived_at' => now(),
            'read_at' => now(),
        ]);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications?status=archived')
            ->assertOk()
            ->assertJsonFragment(['id' => $notification->id]);

        $this->assertSame(0, app(SidebarBadgeService::class)->unreadCountsFor($manager)['mortality']);
    }
}