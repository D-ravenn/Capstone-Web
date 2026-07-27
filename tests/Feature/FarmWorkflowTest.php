<?php

namespace Tests\Feature;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Services\BatchDailyLogService;
use App\Services\MedicationProgramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FarmWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_log_service_builds_logbook_rows_with_am_pm_mortality(): void
    {
        $batch = PoultryBatch::factory()->create([
            'arrival_date' => now()->subDays(2)->toDateString(),
            'current_population' => 1000,
        ]);

        FeedRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'quantity' => 40,
            'record_date' => now()->subDays(1)->toDateString(),
        ]);

        MortalityRecord::factory()->create([
            'poultry_batch_id' => $batch->id,
            'deaths_am' => 2,
            'deaths_pm' => 1,
            'death_count' => 3,
            'record_date' => now()->subDays(1)->toDateString(),
        ]);

        $payload = app(BatchDailyLogService::class)->forBatch($batch->fresh());
        $yesterday = collect($payload['rows'])->firstWhere('date', now()->subDays(1)->toDateString());

        $this->assertNotNull($yesterday);
        $this->assertSame(2, $yesterday['deaths_am']);
        $this->assertSame(1, $yesterday['deaths_pm']);
        $this->assertSame(3, $yesterday['deaths_daily']);
        $this->assertSame(40.0, $yesterday['feed']);
        $this->assertArrayHasKey('today_schedule', $payload);
    }

    public function test_medication_program_service_returns_scaled_schedule_for_batch_age(): void
    {
        $batch = PoultryBatch::factory()->create([
            'bird_count' => 40800,
            'arrival_date' => now()->toDateString(),
        ]);

        $schedule = app(MedicationProgramService::class)->scheduleForBatch($batch);

        $this->assertNotNull($schedule);
        $this->assertSame(0, $schedule['age_day']);
        $this->assertArrayHasKey('am', $schedule['slots']);
        $this->assertSame('Vit C + Electrolytes', $schedule['slots']['am']['substance']);
        $this->assertSame(1200, $schedule['slots']['am']['water_liters']);
    }

    public function test_manager_can_open_batch_daily_log_page(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create();

        $this->actingAs($manager)
            ->get(route('web.poultry-batches.daily-log', $batch))
            ->assertOk()
            ->assertSee('Daily logbook')
            ->assertSee('Patay (Mortality)');
    }

    public function test_secretary_can_record_medicine_on_web_portal(): void
    {
        $secretary = User::factory()->secretary()->create();
        $batch = PoultryBatch::factory()->create();
        $medicine = InventoryItem::factory()->medicine()->create(['current_stock' => 10]);

        $this->actingAs($secretary)
            ->post(route('web.medicine-records.store'), [
                'poultry_batch_id' => $batch->id,
                'inventory_item_id' => $medicine->id,
                'quantity' => 1,
                'dosage' => '5 ml per liter',
                'purpose' => 'Vitamins',
                'record_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('web.medicine-records.index'));

        $this->assertDatabaseHas('medicine_records', [
            'poultry_batch_id' => $batch->id,
            'recorded_by' => $secretary->id,
        ]);
    }

    public function test_manager_can_record_mortality_with_am_pm_on_web_portal(): void
    {
        Storage::fake('public');

        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['current_population' => 500]);

        $this->actingAs($manager)
            ->post(route('web.mortality.store'), [
                'poultry_batch_id' => $batch->id,
                'deaths_am' => 4,
                'deaths_pm' => 2,
                'cause' => 'Heat stress',
                'record_date' => now()->toDateString(),
                'photos' => [UploadedFile::fake()->image('web-evidence.jpg')],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('mortality_records', [
            'poultry_batch_id' => $batch->id,
            'deaths_am' => 4,
            'deaths_pm' => 2,
            'death_count' => 6,
        ]);
        $this->assertSame(494, $batch->fresh()->current_population);
    }
}
