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
        'demo_weight_v1_seeded',
    ];

    /** @var list<string> */
    private const TABLES = [
        'mortality_analyses',
        'mortality_images',
        'mortality_records',
        'weight_records',
        'feed_records',
        'medicine_records',
        'farm_observations',
        'financial_transactions',
        'visitor_scan_logs',
        'visitors',
        'app_notifications',
        'offline_sync_logs',
        'inventory_transactions',
        'approval_requests',
        'audit_logs',
        'batch_assignments',
        'poultry_batches',
        'poultry_houses',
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
        if (Storage::disk('public')->exists('mortality')) {
            Storage::disk('public')->deleteDirectory('mortality');
        }

        if (Storage::disk('public')->exists('poultry-houses')) {
            Storage::disk('public')->deleteDirectory('poultry-houses');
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
