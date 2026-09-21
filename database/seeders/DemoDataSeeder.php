<?php

namespace Database\Seeders;

use App\Models\FarmSetting;
use Database\Seeders\Demo\DemoApprovalRequestsSeeder;
use Database\Seeders\Demo\DemoContext;
use Database\Seeders\Demo\DemoDiseaseDetectionsSeeder;
use Database\Seeders\Demo\DemoEnvironmentalObservationsSeeder;
use Database\Seeders\Demo\DemoFarmSettingsSeeder;
use Database\Seeders\Demo\DemoFeedRecordsSeeder;
use Database\Seeders\Demo\DemoFinanceSeeder;
use Database\Seeders\Demo\DemoHouseHealthSeeder;
use Database\Seeders\Demo\DemoInventorySeeder;
use Database\Seeders\Demo\DemoMedicineRecordsSeeder;
use Database\Seeders\Demo\DemoMortalityAnalysisSeeder;
use Database\Seeders\Demo\DemoMortalityRecordsSeeder;
use Database\Seeders\Demo\DemoNotificationsSeeder;
use Database\Seeders\Demo\DemoPoultryBatchesSeeder;
use Database\Seeders\Demo\DemoPoultryHousesSeeder;
use Database\Seeders\Demo\DemoUsersSeeder;
use Database\Seeders\Demo\DemoVisitorsSeeder;
use Database\Seeders\Demo\DemoWeightRecordsSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! in_array(config('app.env'), ['local', 'testing'], true)) {
            throw new \RuntimeException('Demo data may only be seeded in local or testing environments.');
        }
        if (FarmSetting::getValue(DemoContext::FLAG) === '1') {
            $this->command?->warn('Demo dataset v6 already seeded. Run DemoRefreshOperationalSeeder to replace operational data without touching users.');

            return;
        }
        DB::transaction(function () {
            $this->call([
                DemoFarmSettingsSeeder::class,
                DemoUsersSeeder::class,
                DemoPoultryHousesSeeder::class,
                DemoPoultryBatchesSeeder::class,
                DemoInventorySeeder::class,
                DemoFeedRecordsSeeder::class,
                DemoMedicineRecordsSeeder::class,
                DemoMortalityRecordsSeeder::class,
                DemoEnvironmentalObservationsSeeder::class,
                DemoHouseHealthSeeder::class,
                DemoMortalityAnalysisSeeder::class,
                DemoDiseaseDetectionsSeeder::class,
                DemoVisitorsSeeder::class,
                DemoNotificationsSeeder::class,
                DemoApprovalRequestsSeeder::class,
                DemoFinanceSeeder::class,
                DemoWeightRecordsSeeder::class,
            ]);
            FarmSetting::setValue(DemoContext::FLAG, '1');
        });
        $this->command?->info('Demo operational data seeded. Existing user accounts were not modified.');
    }
}
