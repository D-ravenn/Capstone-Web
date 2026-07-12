<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Models\FinancialTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FinanceService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?string $from = null, ?string $to = null): array
    {
        $fromDate = $from ? Carbon::parse($from)->startOfMonth() : now()->startOfMonth();
        $toDate = $to ? Carbon::parse($to)->endOfMonth() : now()->endOfMonth();

        $revenue = (float) FinancialTransaction::query()
            ->revenue()
            ->inPeriod($fromDate->toDateString(), $toDate->toDateString())
            ->sum('amount');

        $expenses = (float) FinancialTransaction::query()
            ->expense()
            ->inPeriod($fromDate->toDateString(), $toDate->toDateString())
            ->sum('amount');

        $poultrySales = (float) FinancialTransaction::query()
            ->revenue()
            ->where('category', RevenueCategory::PoultrySales->value)
            ->inPeriod($fromDate->toDateString(), $toDate->toDateString())
            ->sum('amount');

        $manureSales = (float) FinancialTransaction::query()
            ->revenue()
            ->where('category', RevenueCategory::ManureSales->value)
            ->inPeriod($fromDate->toDateString(), $toDate->toDateString())
            ->sum('amount');

        $vitarichSales = (float) FinancialTransaction::query()
            ->revenue()
            ->whereIn('category', [RevenueCategory::VitarichSales->value, RevenueCategory::PoultrySales->value])
            ->inPeriod($fromDate->toDateString(), $toDate->toDateString())
            ->sum('amount');

        $grossProfit = round($revenue - $expenses, 2);

        return [
            'period_from' => $fromDate->toDateString(),
            'period_to' => $toDate->toDateString(),
            'total_revenue' => round($revenue, 2),
            'total_expenses' => round($expenses, 2),
            'gross_profit' => $grossProfit,
            'net_profit' => $grossProfit,
            'poultry_sales' => round($poultrySales, 2),
            'vitarich_sales' => round($vitarichSales, 2),
            'manure_sales' => round($manureSales, 2),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function monthlyTrends(int $months = 5): array
    {
        $series = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();

            $revenue = (float) FinancialTransaction::query()
                ->revenue()
                ->inPeriod($start->toDateString(), $end->toDateString())
                ->sum('amount');

            $vitarich = (float) FinancialTransaction::query()
                ->revenue()
                ->whereIn('category', [RevenueCategory::VitarichSales->value, RevenueCategory::PoultrySales->value])
                ->inPeriod($start->toDateString(), $end->toDateString())
                ->sum('amount');

            $manure = (float) FinancialTransaction::query()
                ->revenue()
                ->where('category', RevenueCategory::ManureSales->value)
                ->inPeriod($start->toDateString(), $end->toDateString())
                ->sum('amount');

            $expenses = (float) FinancialTransaction::query()
                ->expense()
                ->inPeriod($start->toDateString(), $end->toDateString())
                ->sum('amount');

            $series[] = [
                'month' => $start->format('M'),
                'label' => $start->format('M Y'),
                'revenue' => round($revenue, 2),
                'vitarich_revenue' => round($vitarich, 2),
                'manure_revenue' => round($manure, 2),
                'expenses' => round($expenses, 2),
                'profit' => round($revenue - $expenses, 2),
            ];
        }

        return $series;
    }

    /**
     * @return array<string, float>
     */
    public function revenueBreakdown(?string $from = null, ?string $to = null): array
    {
        $fromDate = $from ?? now()->subMonths(4)->startOfMonth()->toDateString();
        $toDate = $to ?? now()->endOfMonth()->toDateString();

        $breakdown = [];
        foreach (RevenueCategory::cases() as $category) {
            $breakdown[$category->value] = (float) FinancialTransaction::query()
                ->revenue()
                ->where('category', $category->value)
                ->inPeriod($fromDate, $toDate)
                ->sum('amount');
        }

        return $breakdown;
    }

    /**
     * @return Collection<int, array{category: string, label: string, amount: float}>
     */
    public function expenseBreakdown(?string $from = null, ?string $to = null): Collection
    {
        $fromDate = $from ?? now()->subMonths(4)->startOfMonth()->toDateString();
        $toDate = $to ?? now()->endOfMonth()->toDateString();

        return collect(ExpenseCategory::cases())->map(function (ExpenseCategory $category) use ($fromDate, $toDate) {
            return [
                'category' => $category->value,
                'label' => $category->label(),
                'amount' => (float) FinancialTransaction::query()
                    ->expense()
                    ->where('category', $category->value)
                    ->inPeriod($fromDate, $toDate)
                    ->sum('amount'),
            ];
        })->filter(fn ($row) => $row['amount'] > 0)->values();
    }

    public function record(array $data): FinancialTransaction
    {
        return FinancialTransaction::query()->create($data);
    }
}
