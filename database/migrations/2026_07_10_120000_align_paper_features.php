<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_observations', function (Blueprint $table) {
            $table->decimal('temperature', 5, 2)->nullable()->after('environmental_conditions');
            $table->decimal('humidity', 5, 2)->nullable()->after('temperature');
        });

        Schema::table('mortality_analyses', function (Blueprint $table) {
            $table->string('risk_level', 20)->default('low')->after('confidence_score');
            $table->string('trend_indicator', 50)->nullable()->after('risk_level');
            $table->json('metrics')->nullable()->after('trend_indicator');
        });

        Schema::create('offline_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('device_id', 100)->nullable();
            $table->string('direction', 20); // push | pull
            $table->unsignedInteger('records_count')->default(0);
            $table->json('payload_summary')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->index(['user_id', 'synced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_sync_logs');

        Schema::table('mortality_analyses', function (Blueprint $table) {
            $table->dropColumn(['risk_level', 'trend_indicator', 'metrics']);
        });

        Schema::table('farm_observations', function (Blueprint $table) {
            $table->dropColumn(['temperature', 'humidity']);
        });
    }
};
