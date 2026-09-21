<?php

namespace App\Enums;

enum RevenueCategory: string
{
    case VitarichSales = 'vitarich_sales';
    case PoultrySales = 'poultry_sales';
    case ManureSales = 'manure_sales';
    case SackSales = 'sack_sales';
    case OtherIncome = 'other_income';

    public function label(): string
    {
        return match ($this) {
            self::VitarichSales => 'Vitarich harvest revenue',
            self::PoultrySales => 'Harvest revenue (legacy)',
            self::ManureSales => 'Chicken manure revenue',
            self::SackSales => 'Used feed sack (sako) revenue',
            self::OtherIncome => 'Other farm income',
        };
    }

    /**
     * @return list<self>
     */
    public static function secretaryRecordable(): array
    {
        return [
            self::ManureSales,
            self::SackSales,
            self::OtherIncome,
        ];
    }
}
