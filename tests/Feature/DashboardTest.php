<?php

namespace Tests\Feature;

use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Models\ApprovalRequest;
use App\Models\FeedRecord;
use App\Models\FinancialTransaction;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_web_dashboard_shows_overview(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryBatch::factory()->create();
        MortalityRecord::factory()->create([
            'record_date' => now()->toDateString(),
            'death_count' => 4,
        ]);
        FeedRecord::factory()->create([
            'record_date' => now()->toDateString(),
            'quantity' => 120,
        ]);
        InventoryItem::factory()->lowStock()->create();

        $response = $this->actingAs($manager)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Overview')
            ->assertSee('Active batches')
            ->assertSee('Birds alive')
            ->assertSee('Today’s mortality')
            ->assertSee('Today’s feed')
            ->assertSee('Low-stock items')
            ->assertSee('Visitors today')
            ->assertSee('Needs attention')
            ->assertSee('Current flock status')
            ->assertSee('Monthly income & expenses')
            ->assertSee('Recent activity')
            ->assertSee('Mortality trend')
            ->assertSee('House status')
            ->assertDontSee('Farm health indicators')
            ->assertDontSee('Recent observations');
    }

    public function test_manager_dashboard_includes_summaries(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryBatch::factory()->create();
        MortalityRecord::factory()->create([
            'record_date' => now()->toDateString(),
            'death_count' => 4,
        ]);
        FeedRecord::factory()->create([
            'record_date' => now()->toDateString(),
            'quantity' => 120,
        ]);
        MedicineRecord::factory()->count(3)->create([
            'record_date' => now()->toDateString(),
        ]);
        InventoryItem::factory()->lowStock()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJsonPath('mortality_today', 4)
            ->assertJsonPath('todays_farm_summary.mortality_birds', 4)
            ->assertJsonPath('todays_farm_summary.feed_consumed', 120)
            ->assertJsonPath('todays_farm_summary.medicine_records', 3)
            ->assertJsonPath('todays_farm_summary.inventory_alerts', 1)
            ->assertJsonStructure([
                'active_batches',
                'current_flock_status',
                'house_status_board',
                'house_health_chart' => [
                    'labels',
                    'counts',
                    'percentages',
                    'colors',
                    'total',
                    'details',
                ],
                'low_stock_items',
                'recent_monitoring',
                'production_summary',
                'todays_farm_summary' => [
                    'mortality_birds',
                    'feed_consumed',
                    'feed_unit',
                    'medicine_records',
                    'visitors_checked_in',
                    'inventory_alerts',
                ],
                'alerts',
                'todays_tasks',
                'farm_health',
                'mortality_insights',
                'recent_activity',
                'batch_population_chart',
            ]);
    }

    public function test_house_health_chart_counts_unique_houses(): void
    {
        $manager = User::factory()->manager()->create();
        $house = \App\Models\PoultryHouse::factory()->create(['name' => 'Shared House']);
        PoultryBatch::factory()->create([
            'poultry_house_id' => $house->id,
            'batch_code' => 'SHARED-A',
        ]);
        PoultryBatch::factory()->create([
            'poultry_house_id' => $house->id,
            'batch_code' => 'SHARED-B',
        ]);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJsonPath('house_health_chart.total', 1);

        $this->assertGreaterThanOrEqual(2, count($response->json('house_status_board')));
    }

    public function test_flockman_dashboard_is_scoped_to_assigned_batches(): void
    {
        $flockman = User::factory()->flockman()->create();
        $assigned = PoultryBatch::factory()->create();
        $other = PoultryBatch::factory()->create();
        $assigned->poultryHouse->flockmen()->sync([$flockman->id]);
        $assigned->flockmen()->sync([$flockman->id]);

        MortalityRecord::factory()->create([
            'poultry_batch_id' => $assigned->id,
            'record_date' => now()->toDateString(),
            'death_count' => 2,
        ]);
        MortalityRecord::factory()->create([
            'poultry_batch_id' => $other->id,
            'record_date' => now()->toDateString(),
            'death_count' => 10,
        ]);

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('mortality_today', 2)
            ->assertJsonCount(1, 'active_batches');
    }

    public function test_manager_sees_pending_approval_alert(): void
    {
        $manager = User::factory()->manager()->create();
        ApprovalRequest::factory()->create();

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard');

        $response->assertOk();
        $this->assertNotEmpty(
            collect($response->json('alerts'))->where('type', 'approval'),
        );
    }

    public function test_flockman_sees_feed_reminder_when_no_feed_today(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/dashboard');

        $response->assertOk();
        $this->assertNotEmpty(
            collect($response->json('alerts'))->where('type', 'batch_reminder'),
        );
    }

    public function test_flockman_feed_reminder_cleared_after_recording_feed(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = PoultryBatch::factory()->create();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);
        FeedRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/dashboard');

        $this->assertEmpty(
            collect($response->json('alerts'))->where('type', 'batch_reminder'),
        );
    }

    private function seedBatchWithConfidentialRevenue(): PoultryBatch
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create([
            'birds_harvested' => 38000,
            'status' => 'harvested',
        ]);

        FinancialTransaction::query()->create([
            'entry_type' => FinancialEntryType::Revenue,
            'category' => RevenueCategory::VitarichSales->value,
            'amount' => 550000,
            'description' => 'Manual Vitarich settlement',
            'transaction_date' => now()->toDateString(),
            'poultry_batch_id' => $batch->id,
            'recorded_by' => $manager->id,
        ]);

        FeedRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
            'quantity' => 250,
        ]);

        return $batch;
    }

    /**
     * @param  array<string, mixed>  $insights
     * @param  list<string>  $forbiddenKeys
     */
    private function assertBatchInsightsExcludeFinancialFields(array $insights, array $forbiddenKeys = [
        'revenue',
        'vitarich_revenue',
        'manure_revenue',
        'expenses',
        'net_profit',
        'price_per_kg',
        'projected_revenue',
    ]): void {
        $this->assertArrayNotHasKey('top_revenue', $insights);

        foreach ($insights as $insight) {
            if (! is_array($insight)) {
                continue;
            }

            foreach ($forbiddenKeys as $key) {
                $this->assertArrayNotHasKey($key, $insight, "Unexpected confidential field [{$key}] in batch_insights.");
            }
        }
    }

    public function test_manager_api_dashboard_includes_financial_batch_insights(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = $this->seedBatchWithConfidentialRevenue();

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk();

        $this->assertNotNull($response->json('financial_summary'));
        $this->assertNotEmpty($response->json('financial_trends'));

        $insights = $response->json('batch_insights');
        $this->assertIsArray($insights);
        $this->assertArrayHasKey('top_revenue', $insights);
        $this->assertSame($batch->batch_code, $insights['top_revenue']['batch_code'] ?? null);
        $this->assertSame(550000.0, (float) ($insights['top_revenue']['revenue'] ?? 0));
        $this->assertArrayHasKey('top_feed', $insights);
    }

    public function test_secretary_api_dashboard_excludes_confidential_batch_insights(): void
    {
        $secretary = User::factory()->secretary()->create();
        $batch = $this->seedBatchWithConfidentialRevenue();

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk();

        $this->assertNull($response->json('financial_summary'));
        $this->assertSame([], $response->json('financial_trends'));

        $insights = $response->json('batch_insights');
        $this->assertIsArray($insights);
        $this->assertBatchInsightsExcludeFinancialFields($insights);
        $this->assertSame($batch->batch_code, $insights['top_feed']['batch_code'] ?? null);
        $this->assertArrayHasKey('top_weight', $insights);
        $this->assertArrayHasKey('lowest_mortality', $insights);
    }

    public function test_flockman_api_dashboard_excludes_financial_information(): void
    {
        $flockman = User::factory()->flockman()->create();
        $batch = $this->seedBatchWithConfidentialRevenue();
        $batch->poultryHouse->flockmen()->sync([$flockman->id]);
        $batch->flockmen()->sync([$flockman->id]);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk();

        $this->assertNull($response->json('financial_summary'));
        $this->assertSame([], $response->json('financial_trends'));
        $this->assertSame([], $response->json('batch_insights'));
    }
}
