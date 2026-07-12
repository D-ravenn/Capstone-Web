<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('poultry_batches');

        // Normalize legacy column names to the paper-aligned schema.
        if (in_array('initial_quantity', $columns, true) && ! in_array('bird_count', $columns, true)) {
            Schema::table('poultry_batches', function (Blueprint $table) {
                $table->renameColumn('initial_quantity', 'bird_count');
            });
        }

        $columns = Schema::getColumnListing('poultry_batches');
        if (in_array('current_quantity', $columns, true) && ! in_array('current_population', $columns, true)) {
            Schema::table('poultry_batches', function (Blueprint $table) {
                $table->renameColumn('current_quantity', 'current_population');
            });
        }

        $columns = Schema::getColumnListing('poultry_batches');
        if (in_array('notes', $columns, true) && ! in_array('remarks', $columns, true)) {
            Schema::table('poultry_batches', function (Blueprint $table) {
                $table->renameColumn('notes', 'remarks');
            });
        }

        Schema::table('poultry_batches', function (Blueprint $table) {
            $cols = Schema::getColumnListing('poultry_batches');

            if (! in_array('supplier', $cols, true)) {
                $table->string('supplier')->nullable()->after('breed');
            }
            if (! in_array('expected_harvest_date', $cols, true)) {
                $table->date('expected_harvest_date')->nullable()->after('arrival_date');
            }
            if (! in_array('remarks', $cols, true)) {
                $table->text('remarks')->nullable();
            }
        });

        // Map legacy statuses to paper statuses.
        DB::table('poultry_batches')->where('status', 'active')->update(['status' => 'growing']);
        DB::table('poultry_batches')->where('status', 'finished')->update(['status' => 'harvested']);
        DB::table('poultry_batches')->where('status', 'completed')->update(['status' => 'closed']);

        // If harvested_at is set but status still growing, mark harvested.
        if (in_array('harvested_at', Schema::getColumnListing('poultry_batches'), true)) {
            DB::table('poultry_batches')
                ->whereNotNull('harvested_at')
                ->where('status', 'growing')
                ->update(['status' => 'harvested']);
        }
    }

    public function down(): void
    {
        // Irreversible data normalization; keep schema forward-compatible.
    }
};
