<?php

namespace Database\Seeders\Demo;

use App\Models\FarmSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Clears operational demo tables only. Never touches users, passwords, sessions, or farm settings
 * (except demo-dataset flags).
 */
class DemoOperationalResetSeeder extends Seeder
{
    /** @var list<string> */
    private const TABLES = [
        'mortality_analyses',
        'mortality_images',
        'mortality_record_images',
        'mortality_records',
        'disease_detections',
        'weight_records',
        'feed_records',
        'medicine_records',
        'farm_observations',
        'financial_transactions',
        'visitor_scan_logs',
        'visitors',
        'app_notifications',
        'notifications',
        'offline_sync_logs',
        'inventory_transactions',
        'inventory_items',
        'batch_assignments',
        'house_assignments',
        'poultry_batches',
        'poultry_houses',
        'audit_logs',
    ];

    /** @var list<string> */
    private const FLAGS = [
        'demo_dataset_v2_seeded',
        'demo_dataset_v3_seeded',
        'demo_dataset_v4_seeded',
        'demo_dataset_v5_seeded',
        'demo_dataset_v6_seeded',
        'demo_weight_v1_seeded',
    ];

    public function run(): void
    {
        foreach (['mortality', 'poultry-houses', 'visitor-signatures'] as $directory) {
            if (Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->deleteDirectory($directory);
            }
        }

        Schema::disableForeignKeyConstraints();
        try {
            foreach (self::TABLES as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        foreach (self::FLAGS as $flag) {
            FarmSetting::query()->where('key', $flag)->delete();
        }
    }
}
