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
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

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
                // Active (non-archived) alerts for the same logical condition must not duplicate.
                $exists = AppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('type', $type)
                    ->whereNull('archived_at')
                    ->where('data->dedupe_key', $dedupeKey)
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
     * Idempotent reconciliation: create due alerts and archive cleared conditions.
     * Safe to call repeatedly. Not invoked from badge/dashboard/notification GET reads.
     *
     * @return bool false when one or more rule groups failed
     */
    public function syncOperationalAlerts(): bool
    {
        FarmSetting::ensureDefaults();
        $ok = true;

        foreach ([
            fn () => $this->reconcileResolvedConditions(),
            fn () => $this->syncInventoryAlerts(),
            fn () => $this->syncBatchOperationalAlerts(),
            fn () => $this->syncVisitorOverstayAlerts(),
        ] as $callback) {
            try {
                $callback();
            } catch (Throwable $e) {
                $ok = false;
                report($e);
            }
        }

        return $ok;
    }

    public function syncBatchReminders(): void
    {
        $this->syncOperationalAlerts();
    }

    /**
     * Archive active operational alerts that match the query builder callback.
     *
     * @param  NotificationType|list<NotificationType>  $types
     * @param  callable(\Illuminate\Database\Eloquent\Builder): void|null  $constrain
     */
    public function archiveActiveAlerts(NotificationType|array $types, ?callable $constrain = null): int
    {
        $types = is_array($types) ? $types : [$types];

        $query = AppNotification::query()
            ->whereNull('archived_at')
            ->whereIn('type', array_map(
                fn (NotificationType $type) => $type->value,
                $types,
            ));

        if ($constrain !== null) {
            $constrain($query);
        }

        $count = 0;
        $query->orderBy('id')->each(function (AppNotification $notification) use (&$count) {
            $notification->archive();
            $count++;
        });

        return $count;
    }

    public function resolveInventoryStockAlerts(InventoryItem $item): void
    {
        if (! $item->isCriticalStock()) {
            $this->archiveActiveAlerts(NotificationType::CriticalStock, function ($query) use ($item) {
                $query->where('data->dedupe_key', 'critical-stock-'.$item->id);
            });
        }

        if (! $item->isLowStock()) {
            $this->archiveActiveAlerts(NotificationType::LowStock, function ($query) use ($item) {
                $query->where('data->dedupe_key', 'low-stock-'.$item->id);
            });
        }
    }

    public function refreshInventoryStockAlerts(InventoryItem $item): void
    {
        $this->resolveInventoryStockAlerts($item);
        $this->notifyLowStock($item);
    }

    public function resolveMissingFeedAlerts(int $poultryBatchId, string $recordDate): void
    {
        $this->archiveActiveAlerts(
            [NotificationType::MissingFeed, NotificationType::BatchReminder],
            function ($query) use ($poultryBatchId, $recordDate) {
                $query->where('poultry_batch_id', $poultryBatchId)
                    ->where(function ($inner) use ($poultryBatchId, $recordDate) {
                        $inner->where('data->dedupe_key', 'missing-feed-'.$poultryBatchId.'-'.$recordDate)
                            ->orWhere('data->dedupe_key', 'like', 'batch-reminder-'.$poultryBatchId.'-'.$recordDate.'-%');
                    });
            },
        );
    }

    public function resolveMissingMedicineAlerts(int $poultryBatchId): void
    {
        $this->archiveActiveAlerts(NotificationType::MissingMedicine, function ($query) use ($poultryBatchId) {
            $query->where('poultry_batch_id', $poultryBatchId)
                ->where('data->dedupe_key', 'like', 'missing-med-'.$poultryBatchId.'-%');
        });
    }

    public function resolveMissingEnvironmentalAlerts(int $poultryBatchId, string $recordDate): void
    {
        $this->archiveActiveAlerts(NotificationType::MissingEnvironmental, function ($query) use ($poultryBatchId, $recordDate) {
            $query->where('poultry_batch_id', $poultryBatchId)
                ->where('data->dedupe_key', 'missing-env-'.$poultryBatchId.'-'.$recordDate);
        });
    }

    public function resolveVisitorOverstayAlerts(int $visitorId): void
    {
        $this->archiveActiveAlerts(NotificationType::VisitorOverstay, function ($query) use ($visitorId) {
            $query->where(function ($inner) use ($visitorId) {
                $inner->where('data->dedupe_key', 'visitor-overstay-'.$visitorId)
                    ->orWhere('data->visitor_id', $visitorId);
            });
        });
    }

    public function resolveApprovalRequestAlerts(\App\Models\ApprovalRequest $approvalRequest): void
    {
        $this->archiveActiveAlerts(NotificationType::ApprovalRequest, function ($query) use ($approvalRequest) {
            $query->where(function ($inner) use ($approvalRequest) {
                $inner->where('data->approval_request_id', $approvalRequest->id);
                if ($approvalRequest->subject_user_id) {
                    $inner->orWhere('data->user_id', $approvalRequest->subject_user_id);
                }
            });
        });
    }

    public function resolveBatchLifecycleAlerts(int $poultryBatchId): void
    {
        $this->archiveActiveAlerts(
            [
                NotificationType::MissingFeed,
                NotificationType::BatchReminder,
                NotificationType::MissingMedicine,
                NotificationType::MissingEnvironmental,
                NotificationType::MissingWeight,
                NotificationType::HarvestAge,
            ],
            function ($query) use ($poultryBatchId) {
                $query->where(function ($inner) use ($poultryBatchId) {
                    $inner->where('poultry_batch_id', $poultryBatchId)
                        ->orWhere('data->dedupe_key', 'harvest-age-'.$poultryBatchId);
                });
            },
        );
    }

    /**
     * Fallback: archive alerts whose clear conditions are already true.
     */
    public function reconcileResolvedConditions(): void
    {
        $today = FarmSetting::now()->toDateString();

        InventoryItem::query()->orderBy('id')->each(function (InventoryItem $item) {
            $this->resolveInventoryStockAlerts($item);
        });

        PoultryBatch::query()
            ->active()
            ->orderBy('id')
            ->each(function (PoultryBatch $batch) use ($today) {
                $hasFeed = FeedRecord::query()
                    ->where('poultry_batch_id', $batch->id)
                    ->whereDate('record_date', $today)
                    ->exists();
                if ($hasFeed) {
                    $this->resolveMissingFeedAlerts($batch->id, $today);
                }

                $hasEnv = FarmObservation::query()
                    ->where('poultry_batch_id', $batch->id)
                    ->whereDate('record_date', $today)
                    ->exists();
                if ($hasEnv) {
                    $this->resolveMissingEnvironmentalAlerts($batch->id, $today);
                }

                if ($batch->ageInDays() >= 3) {
                    $recentMedicine = MedicineRecord::query()
                        ->where('poultry_batch_id', $batch->id)
                        ->whereDate('record_date', '>=', FarmSetting::now()->subDays(3)->toDateString())
                        ->exists();
                    if ($recentMedicine) {
                        $this->resolveMissingMedicineAlerts($batch->id);
                    }
                }
            });

        PoultryBatch::query()
            ->where('status', '!=', \App\Enums\BatchStatus::Growing)
            ->orderBy('id')
            ->each(function (PoultryBatch $batch) {
                $this->resolveBatchLifecycleAlerts($batch->id);
            });

        Visitor::query()
            ->whereNotNull('time_out')
            ->orderBy('id')
            ->each(function (Visitor $visitor) {
                $this->resolveVisitorOverstayAlerts($visitor->id);
            });

        \App\Models\ApprovalRequest::query()
            ->where('status', '!=', \App\Enums\ApprovalStatus::Pending->value)
            ->orderBy('id')
            ->each(function (\App\Models\ApprovalRequest $approvalRequest) {
                $this->resolveApprovalRequestAlerts($approvalRequest);
            });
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
        if ($batch === null) {
            return;
        }

        $batchCode = $batch->batch_code ?? '#'.$record->poultry_batch_id;
        $houseId = $batch->poultry_house_id;
        $houseName = $batch->house?->name ?? 'Unknown house';
        $threshold = FarmSetting::mortalitySustainedThreshold();
        $requiredDays = FarmSetting::mortalitySustainedDays();
        $endDate = $record->record_date->copy()->startOfDay();

        for ($day = 0; $day < $requiredDays; $day++) {
            $checkDate = $endDate->copy()->subDays($day);
            $dailyTotal = (int) MortalityRecord::query()
                ->where('poultry_batch_id', $batch->id)
                ->whereDate('record_date', $checkDate)
                ->sum('death_count');

            if ($dailyTotal < $threshold) {
                $this->resolveMortalitySustainedAlert($batch->id);

                return;
            }
        }

        $this->notifyManagersAndSecretaries(
            NotificationType::MortalitySustained,
            'Sustained high mortality',
            "{$houseName} (batch {$batchCode}) recorded {$threshold}+ deaths per day for {$requiredDays} consecutive days. Contact the veterinarian to review the flock.",
            NotificationPriority::Critical,
            $houseId,
            $batch->id,
            [
                'death_count' => $record->death_count,
                'sustained_threshold' => $threshold,
                'sustained_days' => $requiredDays,
                'mortality_record_id' => $record->id,
            ],
            'mortality-sustained-'.$batch->id,
        );
    }

    public function resolveMortalitySustainedAlert(int $poultryBatchId): void
    {
        $this->archiveActiveAlerts(NotificationType::MortalitySustained, function ($query) use ($poultryBatchId) {
            $query->where('poultry_batch_id', $poultryBatchId)
                ->where('data->dedupe_key', 'mortality-sustained-'.$poultryBatchId);
        });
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
        $now = FarmSetting::now()->startOfDay();

        InventoryItem::query()->each(function (InventoryItem $item) use ($now) {
            $this->notifyLowStock($item);

            if ($item->expires_at === null) {
                return;
            }

            $days = $now->diffInDays($item->expires_at->copy()->startOfDay(), false);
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
        $today = FarmSetting::now()->toDateString();
        $harvestAge = FarmSetting::harvestAgeDays();
        $medicineSince = FarmSetting::now()->subDays(3)->toDateString();

        PoultryBatch::query()
            ->active()
            ->with(['house', 'flockmen'])
            ->each(function (PoultryBatch $batch) use ($today, $harvestAge, $medicineSince) {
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

                if ($batch->ageInDays() >= 3) {
                    $recentMedicine = MedicineRecord::query()
                        ->where('poultry_batch_id', $batch->id)
                        ->whereDate('record_date', '>=', $medicineSince)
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

                $weightInterval = FarmSetting::weightIntervalDays();
                if ($batch->ageInDays() >= $weightInterval) {
                    $lastWeight = $batch->latestWeightRecord();
                    $daysSinceWeight = $lastWeight
                        ? $lastWeight->record_date->diffInDays(FarmSetting::now()->startOfDay())
                        : $batch->ageInDays();

                    if ($daysSinceWeight >= $weightInterval) {
                        $this->notifyManagersAndSecretaries(
                            NotificationType::MissingWeight,
                            'Weight record due',
                            "Batch {$batch->batch_code} is due for weighing (farm schedule: every {$weightInterval} days).",
                            NotificationPriority::Warning,
                            $houseId,
                            $batch->id,
                            null,
                            'missing-weight-'.$batch->id.'-'.$today,
                        );
                    }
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
        $cutoff = FarmSetting::now()->subHours($maxHours);

        Visitor::query()
            ->whereNull('time_out')
            ->orderBy('id')
            ->each(function (Visitor $visitor) use ($maxHours, $cutoff) {
                $checkedInAt = Carbon::parse(
                    $visitor->visit_date->toDateString().' '.$visitor->time_in,
                    FarmSetting::timezone(),
                );

                if ($checkedInAt->gt($cutoff)) {
                    return;
                }

                $this->notifyManagersAndSecretaries(
                    NotificationType::VisitorOverstay,
                    'Visitor overstay',
                    "Visitor {$visitor->visitor_name} exceeded authorized stay duration ({$maxHours} hours).",
                    NotificationPriority::Warning,
                    null,
                    null,
                    ['visitor_id' => $visitor->id],
                    'visitor-overstay-'.$visitor->id,
                );
            });
    }
}
