<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_name');
            $table->string('vehicle_info')->nullable();
            $table->string('purpose');
            $table->date('visit_date');
            $table->time('time_in');
            $table->time('time_out')->nullable();
            $table->string('qr_code', 40)->unique();
            $table->json('sanitation_checklist');
            $table->foreignId('registered_by')->constrained('users');
            $table->timestamps();

            $table->index(['visit_date', 'time_out']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
