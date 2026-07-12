<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Growing = 'growing';
    case Harvested = 'harvested';
    case Closed = 'closed';

    /**
     * Human-readable label used in the UI and reports.
     */
    public function label(): string
    {
        return match ($this) {
            self::Growing => 'Growing',
            self::Harvested => 'Harvested',
            self::Closed => 'Closed',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Returns true if the batch is still active in production.
     */
    public function isActive(): bool
    {
        return $this === self::Growing;
    }

    /**
     * Returns true if the production cycle has ended.
     */
    public function isFinished(): bool
    {
        return in_array($this, [
            self::Harvested,
            self::Closed,
        ], true);
    }
}