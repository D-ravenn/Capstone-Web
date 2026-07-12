<?php

namespace App\Enums;

enum NotificationPriority: string
{
    case Critical = 'critical';
    case Warning = 'warning';
    case Informational = 'informational';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::Warning => 'Warning',
            self::Informational => 'Informational',
        };
    }
}
