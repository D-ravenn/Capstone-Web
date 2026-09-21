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
    case MissingWeight = 'missing_weight';
    case HarvestAge = 'harvest_age';
    case MortalityAlert = 'mortality_alert';
    case MortalitySpike = 'mortality_spike';
    case MortalitySustained = 'mortality_sustained';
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
            self::MissingWeight => 'Missing Weight Record',
            self::HarvestAge => 'Harvest Age',
            self::MortalityAlert => 'Mortality Alert',
            self::MortalitySpike => 'Mortality Spike',
            self::MortalitySustained => 'Sustained High Mortality',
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
            self::BatchReminder, self::MissingFeed, self::MissingMedicine, self::MissingEnvironmental, self::MissingWeight, self::HarvestAge => 'batch',
            self::MortalityAlert, self::MortalitySpike, self::MortalitySustained => 'mortality',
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
            self::MortalityAlert, self::MortalitySpike, self::MortalitySustained => 'mortality',
            self::DiseaseScreeningAlert => 'disease',
            self::MissingEnvironmental, self::EnvironmentalAlert => 'observations',
            self::VisitorCheckIn, self::VisitorOverstay, self::VisitorSanitation => 'visitors',
            self::BatchReminder, self::MissingWeight, self::HarvestAge => 'batches',
            self::ApprovalRequest, self::ApprovalResolved => 'users',
            self::System => null,
        };
    }

    /**
     * Types that remain in history but should not inflate prominent sidebar badges.
     */
    public function countsTowardSidebarBadge(): bool
    {
        return match ($this) {
            self::System,
            self::ApprovalResolved,
            self::VisitorCheckIn => false,
            default => true,
        };
    }

    /**
     * Default priority aligned with NotificationService generation rules.
     * Used by factories/tests; production writes still set priority explicitly.
     */
    public function defaultPriority(): NotificationPriority
    {
        return match ($this) {
            self::CriticalStock,
            self::MortalityAlert,
            self::MortalitySpike,
            self::MortalitySustained,
            self::DiseaseScreeningAlert => NotificationPriority::Critical,
            self::System,
            self::ApprovalResolved,
            self::VisitorCheckIn,
            self::MissingMedicine,
            self::HarvestAge => NotificationPriority::Informational,
            default => NotificationPriority::Warning,
        };
    }

    /**
     * Filter/group category for the Notifications page Type filter.
     */
    public function filterCategory(): string
    {
        return match ($this) {
            self::MissingFeed => 'feed',
            self::MissingMedicine => 'medicine',
            self::MortalityAlert, self::MortalitySpike, self::MortalitySustained => 'mortality',
            self::MissingEnvironmental, self::EnvironmentalAlert => 'environment',
            self::LowStock, self::CriticalStock, self::ExpiringInventory => 'inventory',
            self::VisitorCheckIn, self::VisitorOverstay, self::VisitorSanitation => 'visitor',
            self::ApprovalRequest, self::ApprovalResolved => 'approval',
            self::BatchReminder, self::MissingWeight, self::HarvestAge => 'batch',
            self::DiseaseScreeningAlert => 'health',
            self::System => 'system',
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->filterCategory()) {
            'feed' => 'Feed',
            'medicine' => 'Medicine',
            'mortality' => 'Mortality',
            'environment' => 'Environment',
            'inventory' => 'Inventory',
            'visitor' => 'Visitor',
            'approval' => 'Approval',
            'batch' => 'Batch',
            'health' => 'Health Screening',
            default => 'System',
        };
    }

    /**
     * @return array<string, string> category key => label
     */
    public static function filterCategoryOptions(): array
    {
        return [
            'feed' => 'Feed',
            'medicine' => 'Medicine',
            'mortality' => 'Mortality',
            'environment' => 'Environment',
            'inventory' => 'Inventory',
            'visitor' => 'Visitor',
            'approval' => 'Approval',
            'batch' => 'Batch',
            'health' => 'Health Screening',
            'system' => 'System',
        ];
    }

    /**
     * @return list<self>
     */
    public static function typesForFilterCategory(string $category): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type) => $type->filterCategory() === $category,
        ));
    }
}
