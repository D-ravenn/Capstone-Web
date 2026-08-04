<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Idempotent reconciliation for time-based operational alerts.
 *
 * Local development:
 *   php artisan schedule:work
 *   or: php artisan riamel:sync-operational-alerts
 *
 * Production: run the Laravel scheduler every minute
 *   (* * * * * php /path/to/artisan schedule:run)
 * This command is scheduled every 15 minutes with withoutOverlapping.
 */
class SyncOperationalAlertsCommand extends Command
{
    protected $signature = 'riamel:sync-operational-alerts';

    protected $description = 'Reconcile time-based operational alerts (missing records, overstays, expiry, harvest age)';

    public function handle(NotificationService $notificationService): int
    {
        $lock = Cache::lock('riamel.sync-operational-alerts', 120);

        if (! $lock->get()) {
            $this->info('Operational alert sync already running; skipped.');

            return self::SUCCESS;
        }

        try {
            if (! $notificationService->syncOperationalAlerts()) {
                $this->error('Operational alert sync completed with rule failures. See application log.');

                return self::FAILURE;
            }

            $this->info('Operational alerts reconciled.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Operational alert sync failed. See application log.');

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
