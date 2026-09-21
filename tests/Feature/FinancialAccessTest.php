<?php

namespace Tests\Feature;

use App\Enums\RevenueCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretary_cannot_access_finance_index(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary)
            ->get(route('web.finance.index'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_manager_can_access_finance_index(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get(route('web.finance.index'))
            ->assertOk();
    }

    public function test_secretary_can_record_manure_revenue_but_not_vitarich(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary)
            ->post(route('web.finance.store-revenue'), [
                'category' => RevenueCategory::ManureSales->value,
                'amount' => 800,
                'quantity' => 10,
                'unit_price' => 80,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($secretary)
            ->post(route('web.finance.store-revenue'), [
                'category' => RevenueCategory::VitarichSales->value,
                'amount' => 500000,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_secretary_cannot_access_profit_summary_report(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary)
            ->get(route('web.reports.index', ['type' => 'profit-summary']))
            ->assertRedirect(route('web.reports.index'))
            ->assertSessionHas('error');
    }
}
