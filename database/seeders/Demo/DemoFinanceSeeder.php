<?php

namespace Database\Seeders\Demo;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Database\Seeder;

class DemoFinanceSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $batches = PoultryBatch::query()->where('batch_code', 'like', 'DEMO-H-%')->get();
        $finance = app(FinanceService::class);
        for ($month = 7; $month >= 0; $month--) {
            $index = 7 - $month;
            $date = now()->subMonths($month)->startOfMonth()->addDays(6);
            $revenue = 540000 + ($index * 9000);
            $expenses = round($revenue * (0.85 + (($index % 3) * 0.01)), 2);
            $entries = [
                [FinancialEntryType::Revenue, RevenueCategory::VitarichSales, round($revenue * .94, 2), 'Vitarich harvest settlement'],
                [FinancialEntryType::Revenue, RevenueCategory::ManureSales, round($revenue * .06, 2), 'Manure sales'],
                [FinancialEntryType::Expense, ExpenseCategory::Feed, round($expenses * .55, 2), 'Feed purchases'],
                [FinancialEntryType::Expense, ExpenseCategory::Labor, round($expenses * .16, 2), 'Farm labor'],
                [FinancialEntryType::Expense, ExpenseCategory::Medicine, round($expenses * .08, 2), 'Medicine and supplements'],
                [FinancialEntryType::Expense, ExpenseCategory::Utilities, round($expenses * .09, 2), 'Utilities'],
                [FinancialEntryType::Expense, ExpenseCategory::Maintenance, round($expenses * .07, 2), 'Maintenance'],
                [FinancialEntryType::Expense, ExpenseCategory::Other, round($expenses * .05, 2), 'Other operating costs'],
            ];
            foreach ($entries as [$type, $category, $amount, $description]) {
                $finance->record(['entry_type' => $type, 'category' => $category, 'amount' => $amount, 'description' => $description,
                    'buyer_name' => $category === RevenueCategory::ManureSales ? 'GreenGrow Fertilizers' : null,
                    'quantity' => $category === RevenueCategory::ManureSales ? 12 + $index : null,
                    'unit_price' => $category === RevenueCategory::ManureSales ? round($amount / (12 + $index), 2) : null,
                    'transaction_date' => $date->toDateString(), 'poultry_batch_id' => $type === FinancialEntryType::Revenue ? $batches->get($index % max(1, $batches->count()))?->id : null,
                    'recorded_by' => $manager->id]);
            }
        }
    }
}
