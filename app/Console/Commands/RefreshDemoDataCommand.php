<?php

namespace App\Console\Commands;

use App\Services\DemoDataClearService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class RefreshDemoDataCommand extends Command
{
    protected $signature = 'demo:refresh {--force : Skip confirmation prompt}';

    protected $description = 'Clear all demo operational data and seed a fresh 5-month dataset with sample images';

    public function handle(DemoDataClearService $clearService): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete all poultry operational demo data and reseed. Continue?')) {
            $this->warn('Demo refresh cancelled.');

            return self::SUCCESS;
        }

        $this->info('Clearing demo data and uploaded demo images...');
        $clearService->clear();

        $this->info('Seeding fresh 5-month demo dataset...');
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->newLine();
        $this->info('Demo refresh complete.');
        $this->line('Log in with manager@riamelfarm.com / password');
        $this->line('Run: php artisan storage:link (if house/mortality images do not display)');

        return self::SUCCESS;
    }
}
