<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Models\Visitor;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalAlertDeterminismTest extends TestCase
{
    use RefreshDatabase;

    public function test_badge_endpoint_performs_no_operational_alert_writes(): void
    {
        $manager = User::factory()->manager()->create();
        AppNotification::factory()->create(['user_id' => $manager->id]);
        PoultryBatch::factory()->create();
        $checkedInAt = now()->subHours(10);
        Visitor::factory()->create([
            'visit_date' => $checkedInAt->toDateString(),
            'time_in' => $checkedInAt->format('H:i:s'),
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/notifications/badges')
            ->assertOk();

        $writes = collect(DB::getQueryLog())->filter(function (array $query) {
            $sql = strtolower($query['query']);

            return str_contains($sql, 'insert')
                || str_contains($sql, 'update')
                || str_contains($sql, 'delete');
        });

        $this->assertTrue($writes->isEmpty(), 'Badge GET must not write notifications or alert state.');
    }

    public function test_dashboard_summary_does_not_create_notifications(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();
        $before = AppNotification::query()->count();

        $first = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->json();
        $second = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->json();

        $this->assertSame($before, AppNotification::query()->count());
        $this->assertDatabaseMissing('notifications', [
            'type' => NotificationType::MissingFeed->value,
            'poultry_batch_id' => $batch->id,
        ]);
        $this->assertSame(
            collect($first['alerts'] ?? [])->pluck('type')->sort()->values()->all(),
            collect($second['alerts'] ?? [])->pluck('type')->sort()->values()->all(),
        );
    }

    public function test_low_stock_alert_created_once_via_domain_path_and_not_duplicated_on_reconcile(): void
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

        app(NotificationService::class)->notifyLowStock($item->fresh());
        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::LowStock->value)
                ->count()
        );
    }

    public function test_feed_reminder_reconciliation_is_idempotent_and_cleared_by_recording_feed(): void
    {
        $manager = User::factory()->manager()->create();
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();
        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::MissingFeed->value)
                ->where('poultry_batch_id', $batch->id)
                ->count()
        );
        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $flockman->id)
                ->where('type', NotificationType::BatchReminder->value)
                ->count()
        );

        FeedRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
            'recorded_by' => $flockman->id,
        ]);

        // Factory bypasses domain service; scheduled reconcile is the fallback clear path.
        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertSame(
            0,
            AppNotification::query()
                ->whereNull('archived_at')
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::MissingFeed->value)
                ->where('poultry_batch_id', $batch->id)
                ->count()
        );
    }

    public function test_visitor_overstay_reconciliation_is_idempotent(): void
    {
        $manager = User::factory()->manager()->create();
        $checkedInAt = now()->subHours(8);
        Visitor::factory()->create([
            'visitor_name' => 'Overstay Guest',
            'visit_date' => $checkedInAt->toDateString(),
            'time_in' => $checkedInAt->format('H:i:s'),
        ]);

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();
        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::VisitorOverstay->value)
                ->count()
        );
    }

    public function test_recent_visitor_does_not_false_positive_overstay_before_cutoff(): void
    {
        $manager = User::factory()->manager()->create();
        Visitor::factory()->create([
            'time_in' => now()->format('H:i:s'),
            'visit_date' => now()->toDateString(),
        ]);

        app(NotificationService::class)->syncVisitorOverstayAlerts();

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $manager->id,
            'type' => NotificationType::VisitorOverstay->value,
        ]);
    }

    public function test_concurrent_reconciliation_does_not_duplicate_alerts(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $this->artisan('riamel:sync-operational-alerts')->assertSuccessful();

        // Simulate overlapping invocations: second call uses the same service path.
        app(NotificationService::class)->syncOperationalAlerts();
        app(NotificationService::class)->syncOperationalAlerts();

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::MissingFeed->value)
                ->where('poultry_batch_id', $batch->id)
                ->count()
        );
    }

    public function test_mortality_sustained_alert_is_domain_triggered_once(): void
    {
        Storage::fake('public');
        FarmSetting::setValue('mortality_sustained_threshold', '90');
        FarmSetting::setValue('mortality_sustained_days', '2');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 40000]);

        foreach ([now()->subDay()->toDateString(), now()->toDateString()] as $index => $date) {
            $payload = [
                'poultry_batch_id' => $batch->id,
                'record_date' => $date,
                'death_count' => 95,
                'cause' => 'Unknown',
                'client_uuid' => '22222222-2222-4222-8222-22222222222'.$index,
            ];

            $this->actingAs($manager, 'sanctum')
                ->post('/api/mortality-records', [
                    ...$payload,
                    'photos' => [UploadedFile::fake()->image("bird-{$index}.jpg")],
                ])->assertSuccessful();
        }

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('user_id', $manager->id)
                ->where('type', NotificationType::MortalitySustained->value)
                ->count()
        );
        $this->assertSame(2, MortalityRecord::query()->count());
    }

    public function test_pending_approval_alert_remains_domain_triggered(): void
    {
        $manager = User::factory()->manager()->create();
        $secretary = User::factory()->secretary()->create();
        $house = \App\Models\PoultryHouse::factory()->create();

        $this->actingAs($secretary, 'sanctum')->postJson('/api/users', [
            'name' => 'Pending Worker',
            'email' => 'pending-worker@example.com',
            'role' => 'flockman',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'poultry_house_id' => $house->id,
        ])->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $manager->id,
            'type' => NotificationType::ApprovalRequest->value,
        ]);

        $before = AppNotification::query()
            ->where('type', NotificationType::ApprovalRequest->value)
            ->count();

        $this->actingAs($manager, 'sanctum')->getJson('/api/notifications/badges')->assertOk();

        $this->assertSame(
            $before,
            AppNotification::query()
                ->where('type', NotificationType::ApprovalRequest->value)
                ->count()
        );
    }
}
