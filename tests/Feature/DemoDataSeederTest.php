<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\InventoryCategory;
use App\Enums\UserRole;
use App\Models\FeedRecord;
use App\Models\FinancialTransaction;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\MedicineRecord;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_blocked_in_production(): void
    {
        Config::set('app.env', 'production');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Demo data may only be seeded in local or testing environments.');

        $this->seed(DemoDataSeeder::class);
    }

    public function test_demo_data_is_complete_and_safe(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'manager@riameldemo.test')->count());
        $this->assertSame(1, User::query()->where('email', 'secretary@riameldemo.test')->count());
        $this->assertSame(11, User::query()->where('role', UserRole::Flockman)->where('email', 'like', 'flockman%@riameldemo.test')->count());

        $this->seed(DemoDataSeeder::class);
        $this->assertSame(1, User::query()->where('email', 'manager@riameldemo.test')->count());
        $this->assertSame(4, PoultryHouse::query()->count());
        $this->assertSame(4, PoultryBatch::query()->count());
        $this->assertSame(2, PoultryBatch::query()->where('status', BatchStatus::Growing)->count());
        $this->assertSame(0, PoultryBatch::query()->where('status', BatchStatus::Growing)
            ->whereHas('poultryHouse', fn ($q) => $q->whereIn('name', ['House 3', 'House 4']))
            ->count());
        $this->assertTrue(PoultryHouse::query()->where('name', 'House 3')->where('status', 'active')->whereDoesntHave('batches', fn ($q) => $q->where('status', BatchStatus::Growing))->exists());
        $this->assertTrue(PoultryHouse::query()->where('name', 'House 4')->where('status', 'maintenance')->exists());

        $this->assertSame(0, PoultryBatch::query()->where('status', BatchStatus::Growing)
            ->selectRaw('poultry_house_id, count(*) as total')
            ->groupBy('poultry_house_id')
            ->having('total', '>', 1)
            ->count());

        $this->assertSame(0, InventoryItem::query()->where('current_stock', '<', 0)->count());
        $this->assertGreaterThan(0, InventoryTransaction::query()->count());

        foreach (PoultryBatch::query()->get() as $batch) {
            $deaths = (int) $batch->mortalityRecords()->sum('death_count');
            $this->assertLessThanOrEqual((int) $batch->bird_count, $deaths, $batch->batch_code.' mortality exceeds bird count');
            $this->assertGreaterThanOrEqual(0, (int) $batch->current_population, $batch->batch_code);

            if ($batch->status === BatchStatus::Growing) {
                $this->assertSame(
                    max(0, (int) $batch->bird_count - $deaths),
                    (int) $batch->current_population,
                    $batch->batch_code.' population does not match mortality',
                );
            }
        }

        $this->assertSame(0, FeedRecord::query()->whereHas('item', fn ($q) => $q->where('category', '!=', InventoryCategory::Feed))->count());
        $this->assertSame(0, MedicineRecord::query()->whereHas('item', fn ($q) => $q->where('category', '!=', InventoryCategory::Medicine))->count());
        $this->assertSame(0, User::query()->where('email', 'like', 'flockman%@riameldemo.test')->where('role', '!=', UserRole::Flockman)->count());

        foreach (Visitor::query()->get() as $visitor) {
            if ($visitor->time_out === null) {
                continue;
            }
            $this->assertNotSame('', (string) $visitor->time_in, 'visitor missing time_in');
            $this->assertNotNull($visitor->signature_path, 'visitor missing signature');
        }
        $this->assertSame(Visitor::query()->count(), Visitor::query()->whereNotNull('signature_path')->count());

        $revenue = (float) FinancialTransaction::revenue()->sum('amount');
        $expenses = (float) FinancialTransaction::expense()->sum('amount');
        $this->assertGreaterThan(0, $revenue);
        $this->assertGreaterThan(0, $expenses);
        $this->assertSame(
            0,
            FinancialTransaction::query()
                ->revenue()
                ->whereIn('category', [
                    \App\Enums\RevenueCategory::VitarichSales->value,
                    \App\Enums\RevenueCategory::PoultrySales->value,
                ])
                ->count(),
            'Demo data must not seed automatic Vitarich harvest revenue.',
        );
        $this->assertGreaterThan(
            0,
            FinancialTransaction::query()->revenue()->where('category', \App\Enums\RevenueCategory::ManureSales->value)->count(),
        );

        $growingHouses = PoultryHouse::query()
            ->whereHas('batches', fn ($q) => $q->where('status', BatchStatus::Growing))
            ->withCount('flockmen')
            ->get();
        $this->assertCount(2, $growingHouses);
        foreach ($growingHouses as $house) {
            $this->assertGreaterThan(0, $house->flockmen_count, $house->name.' has no flockmen');
        }

        $this->assertTrue(MortalityRecord::query()->exists());

        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $this->actingAs($manager, 'sanctum')->getJson('/api/dashboard')->assertOk();
        $this->actingAs($manager)->get(route('dashboard'))->assertOk()->assertSee('Dashboard Overview');
    }
}
