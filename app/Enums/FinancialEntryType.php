<?php

namespace App\Enums;

enum FinancialEntryType: string
{
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Revenue',
            self::Expense => 'Expense',
        };
    }
}
