<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creator-scoped client_uuid for mobile offline/online idempotency.
 *
 * Nullable so historical rows remain valid. Unique (recorded_by, client_uuid)
 * allows multiple NULL client_uuid values while preventing duplicate replays
 * for the same authenticated creator.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = [
        'feed_records',
        'medicine_records',
        'mortality_records',
        'farm_observations',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->string('client_uuid', 100)->nullable()->after('recorded_by');
                $table->unique(['recorded_by', 'client_uuid'], $tableName.'_recorded_by_client_uuid_unique');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropUnique($tableName.'_recorded_by_client_uuid_unique');
                $table->dropColumn('client_uuid');
            });
        }
    }
};
