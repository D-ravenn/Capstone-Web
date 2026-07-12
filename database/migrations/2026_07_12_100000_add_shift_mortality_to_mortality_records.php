<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mortality_records', function (Blueprint $table) {
            $table->unsignedInteger('deaths_am')->nullable()->after('death_count');
            $table->unsignedInteger('deaths_pm')->nullable()->after('deaths_am');
        });
    }

    public function down(): void
    {
        Schema::table('mortality_records', function (Blueprint $table) {
            $table->dropColumn(['deaths_am', 'deaths_pm']);
        });
    }
};
