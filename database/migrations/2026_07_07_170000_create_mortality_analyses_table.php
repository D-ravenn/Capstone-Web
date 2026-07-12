<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mortality_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mortality_record_id')->constrained('mortality_records')->cascadeOnDelete();
            $table->foreignId('mortality_record_image_id')
                ->nullable()
                ->constrained('mortality_record_images')
                ->nullOnDelete();
            $table->text('analysis_summary');
            $table->text('recommendations');
            $table->unsignedTinyInteger('confidence_score')->default(0);
            $table->string('disclaimer', 500);
            $table->foreignId('analyzed_by')->constrained('users');
            $table->timestamps();

            $table->unique('mortality_record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mortality_analyses');
    }
};
