<?php

namespace App\Services;

use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\FarmObservation;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Collection;

/**
 * Action-required notifications only (product guidelines).
 */
class NotificationService
{
    /**
     * @param  User|iterable<User>  $recipients
     * @param  array<string, mixed>|null  $data
     */
    public function notify(
        User|iterable $recipients,
        NotificationType $type,
        string $title,
        string $message,
        NotificationPriority $priority = NotificationPriority::Informational,
        ?int $poultryHouseId = null,
        ?int $poultryBatchId = null,
        ?array $data = null,
        ?string $dedupeKey = null,
    ): void {
        $users = $recipients instanceof User
            ? collect([$recipients])
            : collect($recipients);

        foreach ($users as $user) {
            if ($dedupeKey !== null) {
                $exists = AppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('type', $type)
                    ->whereNull('archived_at')
                    ->where('data->dedupe_key', $dedupeKey)
                    ->whereDate('created_at', today())
                    ->exists();

                if ($exists) {
                    continue;
                }
            }

            $payload = $data ?? [];
            if ($dedupeKey !== null) {
                $payload['dedupe_key'] = $dedupeKey;
            }

            AppNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'icon' => $type->icon(),
                'priority' => $priority,
                'title' => $title,
                'message' => $message,
                'poultry_house_id' => $poultryHouseId,
                'poultry_batch_id' => $poultryBatchId,
                'data' => $payload ?: null,
            ]);
        }
    }

    public function notifyManagers(
        NotificationType $type,
        string $title,
        string $message,
        NotificationPriority $priority = NotificationPriority::Informational,
        ?int $poultryHouseId = null,
        ?int $poultryBatchId = null,
        ?array $data = null,
        ?string $dedupeKey = null,
    ): void {
        $this->notify(
            User::query()->where('role', UserRole::Manager)->where('is_active', true)->get(),
            $type,
            $title,
            $message,
            $priority,
            $poultryHouseId,
            $poultryBatchId,
            $data,
            $dedupeKey,
        );
    }

    public function notifyManagersAndSecretaries(
        NotificationType $type,
        string $title,
        string $message,
        NotificationPriority $priority = NotificationPriority::Informational,
        ?int $poultryHouseId = null,
        ?int $poultryBatchId = null,
        ?array $data = null,
        ?string $dedupeKey = null,
    ): void {
        $this->notify(
            User::query()
                ->whereIn('role', [UserRole::Manager, UserRole::Secretary])
                ->where('is_active', true)
                ->get(),
            $type,
            $title,
            $message,
            $priority,
            $poultryHouseId,
            $poultryBatchId,
            $data,
            $dedupeKey,
        );
    }

    /**
     * Run all scheduled / operational alert checks.
     */
    public function syncOperationalAlerts(): void
    {
        FarmSetting::ensureDefaults();
        $this->syncInventoryAlerts();
        $this->syncBatchOperationalAlerts();
        $this->syncVisitorOverstayAlerts();
    }

    public function syncBatchReminders(): void
    {
        $this->syncOperationalAlerts();
    }

    public function notifyLowStock(InventoryItem $item): void
    {
        if ($item->isCriticalStock()) {
            $this->notifyManagersAndSecretaries(
                NotificationType::CriticalStock,
                'Critical stock level',
                "{$item->name} has reached a critical stock level ({$item->current_stock} {$item->unit} remaining).",
                NotificationPriority::Critical,
                null,
                null,
                ['inventory_item_id' => $item->id],
                'critical-stock-'.$item->id,
            );

            return;
        }

        if (! $item->isLowStock()) {
            return;
        }

        $this->notifyManagersAndSecretaries(
            NotificationType::LowStock,
            'Low stock alert',
            "{$item->name} stock is below reorder level ({$item->current_stock} {$item->unit} remaining).",
            NotificationPriority::Warning,
            null,
            null,
            ['inventory_item_id' => $item->id],
            'low-stock-'.$item->id,
        );
    }

    public function notifyMortalityRecorded(MortalityRecord $record): void
    {
        $record->loadMissing('batch.house');
        $batch = $record->batch;
        $batchCode = $batch?->batch_code ?? '#'.$record->poultry_batch_id;
        $houseId = $batch?->poultry_house_id;
        $houseName = $batch?->house?->name ?? 'Unknown house';
        $threshold = FarmSetting::mortalityThreshold();

        if ($record->death_count >= $threshold) {
            $this->notifyManagersAndSecretaries(
                NotificationType::MortalityAlert,
                'Mortality threshold exceeded',
                "{$houseName} recorded unusually high mortality today ({$record->death_count} death(s) for batch {$batchCode}).",
                NotificationPriority::Critical,
                $houseId,
                $batch?->id,
                [
                    'mortality_record_id' => $record->id,
                    'death_count' => $record->death_count,
                ],
                'mortality-threshold-'.$record->id,
            );
        }

        $today = $record->record_date->toDateString();
        $todayTotal = (int) MortalityRecord::query()
            ->where('poultry_batch_id', $record->poultry_batch_id)
            ->whereDate('record_date', $today)
            ->sum('death_count');

        $priorAvg = (float) MortalityRecord::query()
            ->where('poultry_batch_id', $record->poultry_batch_id)
            ->whereDate('record_date', '<', $today)
            ->whereDate('record_date', '>=', $record->record_date->copy()->subDays(3))
            ->avg('death_count');

        if ($priorAvg > 0 && $todayTotal >= max($threshold, $priorAvg * 1.5)) {
            $this->notifyManagersAndSecretaries(
                NotificationType::MortalitySpike,
                'Mortality spike detected',
                "Batch {$batchCode} mortality spiked versus recent days (today {$todayTotal} vs recent average ".round($priorAvg, 1).').',
                NotificationPriority::Critical,
                $houseId,
                $batch?->id,
                [
                    'today_total' => $todayTotal,
                    'prior_average' => round($priorAvg, 2),
                    'mortality_record_id' => $record->id,
                ],
                'mortality-spike-'.$record->poultry_batch_id.'-'.$today,
            );
        }
    }

    public function notifyEnvironmentalObservation(FarmObservation $observation): void
    {
        $observation->loadMissing('batch.house');
        $batch = $observation->batch;
        $houseId = $batch?->poultry_house_id;
        $houseName = $batch?->house?->name ?? 'Unknown house';
        $batchCode = $batch?->batch_code ?? '';

        $flags = [];
        if ($observation->temperature !== null) {
            if ($observation->temperature > FarmSetting::tempMax()) {
                $flags[] = "temperature is above acceptable range ({$observation->temperature}°C)";
            } elseif ($observation->temperature < FarmSetting::tempMin()) {
                $flags[] = "temperature is below acceptable range ({$observation->temperature}°C)";
            }
        }
        if ($observation->humidity !== null) {
            if ($observation->humidity > FarmSetting::humidityMax() || $observation->humidity < FarmSetting::humidityMin()) {
                $flags[] = "humidity requires attention ({$observation->humidity}%)";
            }
        }

        if ($flags === []) {
            return;
        }

        $this->notifyManagersAndSecretaries(
            NotificationType::EnvironmentalAlert,
            'Environmental condition alert',
            "{$houseName}".($batchCode ? " / {$batchCode}" : '').': '.implode('; ', $flags).'.',
            NotificationPriority::Warning,
            $houseId,
            $batch?->id,
            ['farm_observation_id' => $observation->id, 'flags' => $flags],
            'env-'.$observation->id,
        );
    }

    public function notifyVisitorCheckIn(Visitor $visitor): void
    {
        $checklist = $visitor->sanitation_checklist ?? [];
        $failed = collect($checklist)->filter(fn ($v) => $v === false || $v === 0 || $v === '0')->isNotEmpty();

        $this->notifyManagersAndSecretaries(
            NotificationType::VisitorCheckIn,
            'Visitor checked in',
            "Visitor {$visitor->visitor_name} checked in (QR {$visitor->qr_code}).",
            NotificationPriority::Informational,
            null,
            null,
            ['visitor_id' => $visitor->id, 'qr_code' => $visitor->qr_code],
            'visitor-in-'.$visitor->id,
        );

        if ($failed) {
            $this->notifyManagersAndSecretaries(
                NotificationType::VisitorSanitation,
                'Visitor sanitation incomplete',
                "Visitor {$visitor->visitor_name} failed one or more sanitation checklist items.",
                NotificationPriority::Warning,
                null,
                null,
                ['visitor_id' => $visitor->id],
                'visitor-sanitation-'.$visitor->id,
            );
        }
    }

    public function syncInventoryAlerts(): void
    {
        InventoryItem::query()->each(function (InventoryItem $item) {
            $this->notifyLowStock($item);

            if ($item->expires_at === null) {
                return;
            }

            $days = now()->startOfDay()->diffInDays($item->expires_at->startOfDay(), false);
            foreach ([7, 14, 30] as $window) {
                if ($days >= 0 && $days <= $window) {
                    $this->notifyManagersAndSecretaries(
                        NotificationType::ExpiringInventory,
                        'Inventory expiring soon',
                        "{$item->name} will expire in {$days} day(s) ({$item->expires_at->toDateString()}).",
                        $days <= 7 ? NotificationPriority::Critical : NotificationPriority::Warning,
                        null,
                        null,
                        ['inventory_item_id' => $item->id, 'days_remaining' => $days],
                        "expiring-{$item->id}-{$window}",
                    );
                    break;
                }
            }
        });
    }

    public function syncBatchOperationalAlerts(): void
    {
        $today = now()->toDateString();
        $harvestAge = FarmSetting::harvestAgeDays();

        PoultryBatch::query()
            ->active()
            ->with(['house', 'flockmen'])
            ->each(function (PoultryBatch $batch) use ($today, $harvestAge) {
                $houseId = $batch->poultry_house_id;
                $houseName = $batch->house?->name ?? 'Unknown house';

                $hasFeed = FeedRecord::query()
                    ->where('poultry_batch_id', $batch->id)
                    ->whereDate('record_date', $today)
                    ->exists();

                if (! $hasFeed) {
                    $this->notifyManagersAndSecretaries(
                        NotificationType::MissingFeed,
                        'Missing feed record',
                        "Batch {$batch->batch_code} has no feed record for today.",
                        NotificationPriority::Warning,
                        $houseId,
                        $batch->id,
                        null,
                        'missing-feed-'.$batch->id.'-'.$today,
                    );

                    /** @var Collection<int, User> $flockmen */
                    $flockmen = $batch->flockmen;
                    foreach ($flockmen as $flockman) {
                        $this->notify(
                            $flockman,
                            NotificationType::BatchReminder,
                            'Daily monitoring reminder',
                            "Please record today's feed for batch {$batch->batch_code}.",
                            NotificationPriority::Warning,
                            $houseId,
                            $batch->id,
                            null,
                            'batch-reminder-'.$batch->id.'-'.$today.'-'.$flockman->id,
                        );
                    }
                }

                $hasMedicine = MedicineRecord::query()
                    ->where('poultry_batch_id', $batch->id)
                    ->whereDate('record_date', $today)
                    ->exists();

                // Medicine is optional daily; only remind if none in last 3 days for growing batches older than 3 days.
                if ($batch->ageInDays() >= 3) {
                    $recentMedicine = MedicineRecord::query()
                        ->where('poultry_batch_id', $batch->id)
                        ->whereDate('record_date', '>=', now()->subDays(3))
                        ->exists();

                    if (! $recentMedicine) {
                        $this->notifyManagersAndSecretaries(
                            NotificationType::MissingMedicine,
                            'Missing medicine records',
                            "Batch {$batch->batch_code} has no medicine records in the last 3 days.",
                            NotificationPriority::Informational,
                            $houseId,
                            $batch->id,
                            null,
                            'missing-med-'.$batch->id.'-'.$today,
                        );
                    }
                }

                $hasEnv = FarmObservation::query()
                    ->where('poultry_batch_id', $batch->id)
                    ->whereDate('record_date', $today)
                    ->exists();

                if (! $hasEnv) {
                    $this->notifyManagersAndSecretaries(
                        NotificationType::MissingEnvironmental,
                        'Missing environmental record',
                        "Batch {$batch->batch_code} ({$houseName}) has no environmental observation for today.",
                        NotificationPriority::Warning,
                        $houseId,
                        $batch->id,
                        null,
                        'missing-env-'.$batch->id.'-'.$today,
                    );
                }

                if ($batch->ageInDays() >= $harvestAge) {
                    $this->notifyManagersAndSecretaries(
                        NotificationType::HarvestAge,
                        'Batch reached harvest age',
                        "Batch {$batch->batch_code} has reached harvest age ({$batch->ageInDays()} days).",
                        NotificationPriority::Informational,
                        $houseId,
                        $batch->id,
                        ['age_days' => $batch->ageInDays()],
                        'harvest-age-'.$batch->id,
                    );
                }
            });
    }

    public function syncVisitorOverstayAlerts(): void
    {
        $maxHours = FarmSetting::visitorMaxHours();
        $cutoff = now()->subHours($maxHours)->format('H:i:s');

        Visitor::query()
            ->whereNull('time_out')
            ->whereDate('visit_date', today())
            ->whereTime('time_in', '<=', $cutoff)
            ->each(function (Visitor $visitor) use ($maxHours) {
                $this->notifyManagersAndSecretaries(
                    NotificationType::VisitorOverstay,
                    'Visitor overstay',
                    "Visitor {$visitor->visitor_name} exceeded authorized stay duration ({$maxHours} hours).",
                    NotificationPriority::Warning,
                    null,
                    null,
                    ['visitor_id' => $visitor->id],
                    'visitor-overstay-'.$visitor->id.'-'.today()->toDateString(),
                );
            });
    }
}
