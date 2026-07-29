<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disease_detections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_house_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('poultry_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('image_path');
            $table->string('original_name', 200)->nullable();
            $table->string('mime_type', 50);
            $table->unsignedInteger('file_size');
            $table->string('status', 20)->default('pending');
            $table->string('predicted_label', 50)->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('probabilities')->nullable();
            $table->string('model_version', 20)->nullable();
            $table->text('advisory_notes')->nullable();
            $table->text('disclaimer');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('predicted_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disease_detections');
    }
};
