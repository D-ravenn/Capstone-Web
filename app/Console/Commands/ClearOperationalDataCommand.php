<?php

namespace App\Console\Commands;

use App\Services\DemoDataClearService;
use Illuminate\Console\Command;

class ClearOperationalDataCommand extends Command
{
    protected $signature = 'farm:clear-data {--force : Skip confirmation prompt}';

    protected $description = 'Wipe all farm operational data and user accounts for a completely fresh start';

    public function handle(DemoDataClearService $clearService): int
    {
        if (! $this->option('force') && ! $this->confirm('Delete ALL farm data and user accounts? This cannot be undone.')) {
            $this->warn('Clear cancelled.');

            return self::SUCCESS;
        }

        $this->info('Clearing all data and accounts...');
        $clearService->clear();

        $this->newLine();
        $this->info('Database wiped. No accounts remain — register or seed users to continue.');

        return self::SUCCESS;
    }
}
