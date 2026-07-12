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
        Schema::create('medicine_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_batch_id')->constrained('poultry_batches');
            // The medicine administered; must be a medicine-category item.
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            // Amount deducted from inventory, in the item's unit.
            $table->decimal('quantity', 12, 2);
            // Human dosage instruction, e.g. "5 ml per liter of drinking water".
            $table->string('dosage');
            $table->string('purpose');
            $table->date('record_date');
            $table->string('remarks', 500)->nullable();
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
        Schema::dropIfExists('medicine_records');
    }
};
