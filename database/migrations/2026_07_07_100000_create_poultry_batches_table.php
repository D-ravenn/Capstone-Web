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
        Schema::create('poultry_batches', function (Blueprint $table) {
            $table->id();

            $table->string('batch_code')->unique();

            $table->foreignId('poultry_house_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('breed');

            $table->string('supplier');

            $table->date('arrival_date');

            $table->date('expected_harvest_date');

            $table->unsignedInteger('bird_count');

            // Updated automatically by mortality records.
            $table->unsignedInteger('current_population');

            $table->string('status', 20)
                ->default('growing');

            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('arrival_date');
            $table->index('expected_harvest_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poultry_batches');
    }
};