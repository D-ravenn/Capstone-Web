<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_observations', function (Blueprint $table) {
            $table->json('observed_signs')->nullable()->after('environmental_conditions');
        });
    }

    public function down(): void
    {
        Schema::table('farm_observations', function (Blueprint $table) {
            $table->dropColumn('observed_signs');
        });
    }
};
