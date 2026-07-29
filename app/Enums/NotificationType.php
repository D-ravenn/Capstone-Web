<?php

namespace App\Enums;

enum NotificationType: string
{
    case ApprovalRequest = 'approval_request';
    case ApprovalResolved = 'approval_resolved';
    case LowStock = 'low_stock';
    case CriticalStock = 'critical_stock';
    case ExpiringInventory = 'expiring_inventory';
    case BatchReminder = 'batch_reminder';
    case MissingFeed = 'missing_feed';
    case MissingMedicine = 'missing_medicine';
    case MissingEnvironmental = 'missing_environmental';
    case HarvestAge = 'harvest_age';
    case MortalityAlert = 'mortality_alert';
    case MortalitySpike = 'mortality_spike';
    case DiseaseScreeningAlert = 'disease_screening_alert';
    case EnvironmentalAlert = 'environmental_alert';
    case VisitorCheckIn = 'visitor_check_in';
    case VisitorOverstay = 'visitor_overstay';
    case VisitorSanitation = 'visitor_sanitation';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::ApprovalRequest => 'Approval Request',
            self::ApprovalResolved => 'Approval Update',
            self::LowStock => 'Low Stock',
            self::CriticalStock => 'Critical Stock',
            self::ExpiringInventory => 'Expiring Inventory',
            self::BatchReminder => 'Batch Reminder',
            self::MissingFeed => 'Missing Feed Record',
            self::MissingMedicine => 'Missing Medicine Record',
            self::MissingEnvironmental => 'Missing Environmental Record',
            self::HarvestAge => 'Harvest Age',
            self::MortalityAlert => 'Mortality Alert',
            self::MortalitySpike => 'Mortality Spike',
            self::DiseaseScreeningAlert => 'Health Screening Alert',
            self::EnvironmentalAlert => 'Environmental Alert',
            self::VisitorCheckIn => 'Visitor Check-In',
            self::VisitorOverstay => 'Visitor Overstay',
            self::VisitorSanitation => 'Visitor Sanitation',
            self::System => 'System',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ApprovalRequest, self::ApprovalResolved => 'approval',
            self::LowStock, self::CriticalStock, self::ExpiringInventory => 'inventory',
            self::BatchReminder, self::MissingFeed, self::MissingMedicine, self::MissingEnvironmental, self::HarvestAge => 'batch',
            self::MortalityAlert, self::MortalitySpike => 'mortality',
            self::DiseaseScreeningAlert => 'health',
            self::EnvironmentalAlert => 'environment',
            self::VisitorCheckIn, self::VisitorOverstay, self::VisitorSanitation => 'visitor',
            self::System => 'system',
        };
    }

    /**
     * Sidebar module key used for unread badge grouping on the web shell.
     * Returns null when the alert should only appear on the Notifications item.
     */
    public function sidebarBadgeKey(): ?string
    {
        return match ($this) {
            self::LowStock, self::CriticalStock, self::ExpiringInventory => 'inventory',
            self::MissingFeed => 'feed',
            self::MissingMedicine => 'medicine',
            self::MortalityAlert, self::MortalitySpike => 'mortality',
            self::DiseaseScreeningAlert => 'disease',
            self::MissingEnvironmental, self::EnvironmentalAlert => 'observations',
            self::VisitorCheckIn, self::VisitorOverstay, self::VisitorSanitation => 'visitors',
            self::BatchReminder, self::HarvestAge => 'batches',
            self::ApprovalRequest, self::ApprovalResolved => 'users',
            self::System => null,
        };
    }
}
