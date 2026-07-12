<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poultry_batches', function (Blueprint $table) {
            $table->string('supplier_company', 120)->default('Vitarich')->after('supplier');
            $table->string('harvest_buyer', 120)->nullable()->after('expected_harvest_date');
            $table->date('harvest_date')->nullable()->after('harvest_buyer');
            $table->unsignedInteger('birds_harvested')->nullable()->after('harvest_date');
            $table->decimal('avg_harvest_weight_kg', 8, 3)->nullable()->after('birds_harvested');
            $table->decimal('total_harvest_kg', 12, 2)->nullable()->after('avg_harvest_weight_kg');
            $table->decimal('harvest_price_per_kg', 10, 2)->nullable()->after('total_harvest_kg');
            $table->decimal('estimated_harvest_revenue', 14, 2)->nullable()->after('harvest_price_per_kg');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('dashboard_layout')->nullable()->after('is_active');
        });

        Schema::create('weight_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches')->cascadeOnDelete();
            $table->date('record_date');
            $table->decimal('avg_weight_kg', 8, 3);
            $table->unsignedInteger('birds_weighed')->nullable();
            $table->decimal('estimated_total_kg', 12, 2)->nullable();
            $table->string('weight_category', 80)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['poultry_batch_id', 'record_date']);
        });

        Schema::create('weight_pricing_brackets', function (Blueprint $table) {
            $table->id();
            $table->string('label', 80);
            $table->decimal('min_weight_kg', 8, 3);
            $table->decimal('max_weight_kg', 8, 3)->nullable();
            $table->decimal('price_per_kg', 10, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_pricing_brackets');
        Schema::dropIfExists('weight_records');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('dashboard_layout');
        });
        Schema::table('poultry_batches', function (Blueprint $table) {
            $table->dropColumn([
                'supplier_company',
                'harvest_buyer',
                'harvest_date',
                'birds_harvested',
                'avg_harvest_weight_kg',
                'total_harvest_kg',
                'harvest_price_per_kg',
                'estimated_harvest_revenue',
            ]);
        });
    }
};
