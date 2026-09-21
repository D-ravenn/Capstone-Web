<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creator-scoped client_uuid for weight-record mobile offline/online idempotency.
 *
 * Matches the operational-record pattern from
 * 2026_08_02_100000_add_client_uuid_to_operational_records_tables.
 *
 * Nullable so historical rows remain valid. Unique (recorded_by, client_uuid)
 * allows multiple NULL client_uuid values on MySQL 8.4.3 while preventing
 * duplicate replays for the same authenticated creator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weight_records', function (Blueprint $table) {
            $table->string('client_uuid', 100)->nullable()->after('recorded_by');
            $table->unique(['recorded_by', 'client_uuid'], 'weight_records_recorded_by_client_uuid_unique');
        });
    }

    public function down(): void
    {
        Schema::table('weight_records', function (Blueprint $table) {
            $table->dropUnique('weight_records_recorded_by_client_uuid_unique');
            $table->dropColumn('client_uuid');
        });
    }
};
