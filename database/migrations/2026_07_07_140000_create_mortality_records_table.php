<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mortality_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches');
            $table->unsignedInteger('death_count');
            $table->string('cause', 255);
            $table->text('description')->nullable();
            $table->date('record_date');
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['poultry_batch_id', 'record_date']);
        });

        Schema::create('mortality_record_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mortality_record_id')
                ->constrained('mortality_records')
                ->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mortality_record_images');
        Schema::dropIfExists('mortality_records');
    }
};
