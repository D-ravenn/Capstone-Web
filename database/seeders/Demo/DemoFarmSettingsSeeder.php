<?php

namespace Database\Seeders\Demo;

use App\Models\FarmSetting;
use Illuminate\Database\Seeder;

class DemoFarmSettingsSeeder extends Seeder
{
    public function run(): void
    {
        FarmSetting::ensureDefaults();
        FarmSetting::setValue('farm_name', 'Riamel Demo Farm');
    }
}
