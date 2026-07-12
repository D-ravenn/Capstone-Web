<?php

namespace App\Enums;

enum RevenueCategory: string
{
    case VitarichSales = 'vitarich_sales';
    case PoultrySales = 'poultry_sales';
    case ManureSales = 'manure_sales';
    case OtherIncome = 'other_income';

    public function label(): string
    {
        return match ($this) {
            self::VitarichSales => 'Vitarich harvest revenue',
            self::PoultrySales => 'Harvest revenue (legacy)',
            self::ManureSales => 'Chicken manure revenue',
            self::OtherIncome => 'Other farm income',
        };
    }
}
