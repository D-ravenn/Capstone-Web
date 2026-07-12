<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Feed = 'feed';
    case Medicine = 'medicine';
    case Maintenance = 'maintenance';
    case Utilities = 'utilities';
    case Labor = 'labor';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Feed => 'Feed expenses',
            self::Medicine => 'Medicine expenses',
            self::Maintenance => 'Maintenance expenses',
            self::Utilities => 'Utilities',
            self::Labor => 'Labor expenses',
            self::Other => 'Other operational costs',
        };
    }
}
