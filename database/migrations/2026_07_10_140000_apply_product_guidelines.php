<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('icon', 40)->nullable()->after('type');
            $table->string('priority', 20)->default('informational')->after('icon');
            $table->foreignId('poultry_house_id')->nullable()->after('priority')->constrained('poultry_houses')->nullOnDelete();
            $table->foreignId('poultry_batch_id')->nullable()->after('poultry_house_id')->constrained('poultry_batches')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->after('read_at');

            $table->index(['user_id', 'archived_at', 'read_at']);
            $table->index(['priority']);
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('critical_level', 12, 2)->nullable()->after('reorder_level');
            $table->date('expires_at')->nullable()->after('critical_level');
        });

        Schema::create('farm_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_settings');

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['critical_level', 'expires_at']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('poultry_house_id');
            $table->dropConstrainedForeignId('poultry_batch_id');
            $table->dropColumn(['icon', 'priority', 'archived_at']);
        });
    }
};
