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
        Schema::create('farm_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches');
            $table->text('observation');
            $table->string('environmental_conditions', 500);
            $table->string('remarks', 500)->nullable();
            $table->date('record_date');
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['poultry_batch_id', 'record_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farm_observations');
    }
};
