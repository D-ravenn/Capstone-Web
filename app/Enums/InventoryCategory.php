<?php

namespace App\Enums;

enum InventoryCategory: string
{
    case Feed = 'feed';
    case Medicine = 'medicine';
    case Supply = 'supply';

    public function label(): string
    {
        return match ($this) {
            self::Feed => 'Feeds',
            self::Medicine => 'Medicines',
            self::Supply => 'Supplies',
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
