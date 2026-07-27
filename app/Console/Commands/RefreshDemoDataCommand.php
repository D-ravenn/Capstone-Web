<?php

namespace App\Console\Commands;

use App\Services\DemoDataClearService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;

class RefreshDemoDataCommand extends Command
{
    protected $signature = 'demo:refresh {--force : Skip confirmation prompt}';

    protected $description = 'Wipe local farm data and reseed the shared web/mobile DemoDataSeeder dataset';

    public function handle(DemoDataClearService $clearService): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete all poultry operational demo data and reseed. Continue?')) {
            $this->warn('Demo refresh cancelled.');

            return self::SUCCESS;
        }

        $this->info('Clearing demo data and uploaded demo images...');
        $clearService->clear();

        $this->info('Seeding shared DemoDataSeeder dataset (web + mobile API)...');
        $this->call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);

        $this->newLine();
        $this->info('Demo refresh complete. Web and mobile now share this MySQL dataset.');
        $this->line('Log in with manager@riameldemo.test / Password123!');
        $this->line('Point the Flutter app API_BASE_URL at this Laravel instance.');
        $this->line('Run: php artisan storage:link (if house/mortality/visitor images do not display)');

        return self::SUCCESS;
    }
}
