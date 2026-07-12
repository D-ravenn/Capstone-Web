<?php

namespace App\Enums;

enum UserRole: string
{
    case Manager = 'manager';
    case Secretary = 'secretary';
    case Flockman = 'flockman';

    /**
     * Human-readable label used in UI and reports.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Farm Manager',
            self::Secretary => 'Secretary',
            self::Flockman => 'Flockman',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
