<?php

namespace App\Services;

use App\Models\FarmSetting;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DemoDataClearService
{
    /** @var list<string> */
    private const DEMO_FLAGS = [
        'demo_dataset_v2_seeded',
        'demo_dataset_v3_seeded',
        'demo_dataset_v4_seeded',
        'demo_dataset_v5_seeded',
        'demo_weight_v1_seeded',
    ];

    /**
     * Operational data tables wiped for a fresh farm start.
     * users, farm_settings (except demo flags), and migrations are preserved.
     *
     * @var list<string>
     */
    private const TABLES = [
        'mortality_analyses',
        'mortality_images',
        'mortality_record_images',
        'mortality_records',
        'weight_records',
        'weight_pricing_brackets',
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
        'approval_requests',
        'audit_logs',
        'batch_assignments',
        'house_assignments',
        'poultry_batches',
        'poultry_houses',
        'personal_access_tokens',
        'sessions',
        'password_reset_tokens',
        'users',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    public function clear(): void
    {
        $this->clearPublicImages();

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

        foreach (self::DEMO_FLAGS as $flag) {
            FarmSetting::query()->where('key', $flag)->delete();
        }

        $this->resetBaseInventory();
    }

    private function clearPublicImages(): void
    {
        foreach (['mortality', 'poultry-houses', 'visitor-signatures', 'profile-photos'] as $directory) {
            if (Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->deleteDirectory($directory);
            }
        }
    }

    private function resetBaseInventory(): void
    {
        if (! Schema::hasTable('inventory_items')) {
            return;
        }

        InventoryItem::query()->delete();
    }
}
