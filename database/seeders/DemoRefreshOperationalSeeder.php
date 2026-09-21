<?php

namespace Database\Seeders;

use Database\Seeders\Demo\DemoOperationalResetSeeder;
use Illuminate\Database\Seeder;

/**
 * Refresh operational demo data while preserving all user accounts.
 */
class DemoRefreshOperationalSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoOperationalResetSeeder::class);
        $this->call(DemoDataSeeder::class);
    }
}
