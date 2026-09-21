<?php

namespace Tests\Feature;

use App\Enums\FinancialEntryType;
use App\Enums\NotificationType;
use App\Enums\RevenueCategory;
use App\Models\AppNotification;
use App\Models\FarmSetting;
use App\Models\FinancialTransaction;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\WeightPricingService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreMobileFixTest extends TestCase
{
    use RefreshDatabase;

    private function seedBatchWithFinancials(): PoultryBatch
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

        FinancialTransaction::query()->create([
            'entry_type' => FinancialEntryType::Expense,
            'category' => 'feed',
            'amount' => 120000,
            'description' => 'Feed',
            'transaction_date' => now()->toDateString(),
            'poultry_batch_id' => $batch->id,
            'recorded_by' => $manager->id,
        ]);

        return $batch;
    }

    private function seedWeightRecord(PoultryBatch $batch): void
    {
        app(WeightPricingService::class)->ensureDefaults();

        WeightRecord::query()->create([
            'poultry_batch_id' => $batch->id,
            'record_date' => now()->toDateString(),
            'avg_weight_kg' => 1.85,
            'birds_weighed' => 50,
            'estimated_total_kg' => round(1.85 * $batch->current_population, 2),
            'weight_category' => 'Standard',
            'recorded_by' => User::factory()->manager()->create()->id,
        ]);
    }

    public function test_secretary_cannot_access_api_financial_report(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/financial')
            ->assertForbidden();
    }

    public function test_secretary_api_batch_performance_excludes_financial_fields(): void
    {
        $secretary = User::factory()->secretary()->create();
        $this->seedBatchWithFinancials();

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/batch-performance')
            ->assertOk();

        $row = collect($response->json('rows'))->first();
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('vitarich_revenue', $row);
        $this->assertArrayNotHasKey('net_profit', $row);
        $this->assertArrayNotHasKey('expenses', $row);
        $this->assertArrayHasKey('batch_code', $row);
        $this->assertArrayHasKey('harvest_recovery_count', $row);
    }

    public function test_secretary_api_comparative_excludes_financial_fields(): void
    {
        $secretary = User::factory()->secretary()->create();
        $this->seedBatchWithFinancials();

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/comparative')
            ->assertOk();

        $row = collect($response->json('rows'))->first();
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('vitarich_revenue', $row);
        $this->assertArrayNotHasKey('net_profit', $row);
    }

    public function test_secretary_api_weight_report_excludes_financial_projections(): void
    {
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create();
        $this->seedWeightRecord($batch);

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/reports/weight')
            ->assertOk();

        $row = collect($response->json('rows'))->first();
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('price_per_kg', $row);
        $this->assertArrayNotHasKey('projected_revenue', $row);
        $this->assertArrayNotHasKey('projected_revenue', $response->json('summary') ?? []);
    }

    public function test_secretary_batch_performance_html_excludes_confidential_values(): void
    {
        $secretary = User::factory()->secretary()->create();
        $this->seedBatchWithFinancials();

        $this->actingAs($secretary)
            ->get(route('web.reports.index', ['type' => 'batch-performance']))
            ->assertOk()
            ->assertDontSee('vitarich_revenue', false)
            ->assertDontSee('net_profit', false)
            ->assertDontSee('550000', false)
            ->assertSee('Batch code', false);
    }

    public function test_secretary_csv_export_excludes_confidential_columns(): void
    {
        $secretary = User::factory()->secretary()->create();
        $this->seedBatchWithFinancials();

        $response = $this->actingAs($secretary)
            ->get(route('web.reports.csv', ['type' => 'batch-performance']));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringNotContainsString('vitarich_revenue', $content);
        $this->assertStringNotContainsString('net_profit', $content);
        $this->assertStringContainsString('batch_code', $content);
    }

    public function test_secretary_pdf_export_excludes_financial_section(): void
    {
        $secretary = User::factory()->secretary()->create();
        $this->seedBatchWithFinancials();

        $response = $this->actingAs($secretary)
            ->get(route('web.reports.pdf', ['type' => 'batch-performance']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        // PDF is binary; verify via presentation layer used by export.
        $presented = app(\App\Services\ReportPresentationService::class)->present(
            app(\App\Services\ReportScopeService::class)->scopeReport(
                app(\App\Services\ReportService::class)->batchPerformanceReport(request()),
                'batch-performance',
                $secretary,
            ),
            'batch-performance',
            $secretary,
        );

        foreach ($presented['sections'] ?? [] as $section) {
            $this->assertArrayNotHasKey('Financial', $section['metrics'] ?? []);
        }
    }

    public function test_manager_can_access_financial_report_and_columns(): void
    {
        $manager = User::factory()->manager()->create();
        $this->seedBatchWithFinancials();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/reports/financial')
            ->assertOk()
            ->assertJsonPath('title', 'Farm Financial Summary');

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/reports/batch-performance')
            ->assertOk();

        $row = collect($response->json('rows'))->first();
        $this->assertArrayHasKey('vitarich_revenue', $row);
        $this->assertArrayHasKey('net_profit', $row);
    }

    public function test_flockman_remains_blocked_from_reports(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/reports/batch-performance')
            ->assertForbidden();

        $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/reports/financial')
            ->assertForbidden();
    }

    public function test_demo_refresh_does_not_seed_automatic_vitarich_revenue(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(
            0,
            FinancialTransaction::query()
                ->revenue()
                ->whereIn('category', [
                    RevenueCategory::VitarichSales->value,
                    RevenueCategory::PoultrySales->value,
                ])
                ->count(),
        );
    }

    public function test_demo_house_three_is_empty_and_house_four_is_maintenance(): void
    {
        $this->seed(DemoDataSeeder::class);

        $house3 = PoultryHouse::query()->where('name', 'House 3')->firstOrFail();
        $house4 = PoultryHouse::query()->where('name', 'House 4')->firstOrFail();

        $this->assertSame('empty', $house3->displayStatus());
        $this->assertSame('Empty', $house3->displayStatusLabel());
        $this->assertSame('maintenance', $house4->displayStatus());
        $this->assertFalse($house4->canReceiveBatch());
    }

    public function test_maintenance_house_cannot_receive_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['status' => 'maintenance']);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-batches', [
            'poultry_house_id' => $house->id,
            'breed' => 'Cobb 500',
            'bird_count' => 38000,
            'arrival_date' => now()->toDateString(),
        ])->assertUnprocessable();
    }

    public function test_continuous_mortality_condition_does_not_duplicate_daily_alerts(): void
    {
        Storage::fake('public');
        FarmSetting::setValue('mortality_sustained_threshold', '90');
        FarmSetting::setValue('mortality_sustained_days', '2');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['bird_count' => 40000, 'current_population' => 39000]);

        foreach ([now()->subDays(2)->toDateString(), now()->subDay()->toDateString(), now()->toDateString()] as $index => $date) {
            $this->actingAs($manager, 'sanctum')
                ->post('/api/mortality-records', [
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date,
                    'death_count' => 95,
                    'cause' => 'Unknown',
                    'client_uuid' => '44444444-4444-4444-8444-4444444444'.$index,
                    'photos' => [\Illuminate\Http\UploadedFile::fake()->image("bird-{$index}.jpg")],
                ])
                ->assertSuccessful();
        }

        $this->assertSame(
            1,
            AppNotification::query()
                ->where('type', NotificationType::MortalitySustained)
                ->where('poultry_batch_id', $batch->id)
                ->whereNull('archived_at')
                ->count(),
        );
    }

    public function test_new_mortality_episode_after_clear_can_alert_again(): void
    {
        Storage::fake('public');
        FarmSetting::setValue('mortality_sustained_threshold', '90');
        FarmSetting::setValue('mortality_sustained_days', '2');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['bird_count' => 40000, 'current_population' => 39000]);

        foreach ([now()->subDays(4)->toDateString(), now()->subDays(3)->toDateString()] as $index => $date) {
            $this->actingAs($manager, 'sanctum')
                ->post('/api/mortality-records', [
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date,
                    'death_count' => 95,
                    'cause' => 'Unknown',
                    'client_uuid' => '55555555-5555-4555-8555-5555555555'.$index,
                    'photos' => [\Illuminate\Http\UploadedFile::fake()->image("first-{$index}.jpg")],
                ])
                ->assertSuccessful();
        }

        $this->assertSame(1, AppNotification::query()->where('type', NotificationType::MortalitySustained)->where('poultry_batch_id', $batch->id)->count());

        $this->actingAs($manager, 'sanctum')
            ->post('/api/mortality-records', [
                'poultry_batch_id' => $batch->id,
                'record_date' => now()->subDays(2)->toDateString(),
                'death_count' => 10,
                'cause' => 'Unknown',
                'client_uuid' => '66666666-6666-4666-8666-666666666666',
                'photos' => [\Illuminate\Http\UploadedFile::fake()->image('clear.jpg')],
            ])
            ->assertSuccessful();

        foreach ([now()->subDay()->toDateString(), now()->toDateString()] as $index => $date) {
            $this->actingAs($manager, 'sanctum')
                ->post('/api/mortality-records', [
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date,
                    'death_count' => 95,
                    'cause' => 'Unknown',
                    'client_uuid' => '77777777-7777-4777-8777-7777777777'.$index,
                    'photos' => [\Illuminate\Http\UploadedFile::fake()->image("second-{$index}.jpg")],
                ])
                ->assertSuccessful();
        }

        $this->assertSame(
            2,
            AppNotification::query()
                ->where('type', NotificationType::MortalitySustained)
                ->where('poultry_batch_id', $batch->id)
                ->count(),
        );
    }
}
