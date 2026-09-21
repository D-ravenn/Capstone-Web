<?php

namespace Database\Seeders\Demo;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Services\FinanceService;
use Illuminate\Database\Seeder;

class DemoFinanceSeeder extends Seeder
{
    public function run(): void
    {
        $manager = DemoContext::manager();
        $finance = app(FinanceService::class);

        for ($month = 4; $month >= 0; $month--) {
            $index = 4 - $month;
            $date = now()->subMonths($month)->startOfMonth()->addDays(8 + ($index % 3));
            $manureRevenue = 1120 + ($index * 160);
            $sackRevenue = 240 + ($index * 40);
            $expenses = 18500 + ($index * 900) + ($index === 2 ? -1200 : 0);

            $entries = [
                [FinancialEntryType::Revenue, RevenueCategory::ManureSales, $manureRevenue, 'Chicken manure sold after house cleanup', 14 + $index, 80.0],
                [FinancialEntryType::Revenue, RevenueCategory::SackSales, $sackRevenue, 'Used feed sacks sold', 30 + ($index * 2), null],
                [FinancialEntryType::Expense, ExpenseCategory::Feed, round($expenses * 0.56, 2), 'Feed purchases for current and previous cycles', null, null],
                [FinancialEntryType::Expense, ExpenseCategory::Labor, round($expenses * 0.15, 2), 'Farm labor', null, null],
                [FinancialEntryType::Expense, ExpenseCategory::Medicine, round($expenses * 0.08, 2), 'Vaccines and supplements', null, null],
                [FinancialEntryType::Expense, ExpenseCategory::Utilities, round($expenses * 0.09, 2), 'Electricity and water', null, null],
                [FinancialEntryType::Expense, ExpenseCategory::Maintenance, round($expenses * 0.07, 2), 'House 4 curtain and drinker repairs', null, null],
                [FinancialEntryType::Expense, ExpenseCategory::Other, round($expenses * 0.05, 2), 'Other operating costs', null, null],
            ];

            foreach ($entries as [$type, $category, $amount, $description, $quantity, $unitPrice]) {
                $finance->record([
                    'entry_type' => $type,
                    'category' => $category,
                    'amount' => $amount,
                    'description' => $description,
                    'buyer_name' => $type === FinancialEntryType::Revenue
                        ? ($category === RevenueCategory::ManureSales ? 'GreenGrow Fertilizers' : 'Local sack buyer')
                        : null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'transaction_date' => $date->toDateString(),
                    'poultry_batch_id' => null,
                    'recorded_by' => $manager->id,
                ]);
            }
        }
    }
}
