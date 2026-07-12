<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('entry_type', 20); // revenue | expense
            $table->string('category', 40);
            $table->decimal('amount', 14, 2);
            $table->string('description', 500)->nullable();
            $table->date('transaction_date');
            $table->foreignId('poultry_batch_id')->nullable()->constrained('poultry_batches')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['entry_type', 'transaction_date']);
            $table->index(['category', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
