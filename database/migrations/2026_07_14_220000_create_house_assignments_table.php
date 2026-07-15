<?php

use App\Enums\BatchStatus;
use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('house_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poultry_house_id')->constrained('poultry_houses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['poultry_house_id', 'user_id']);
        });

        // Backfill from existing batch staffing so current grow cycles keep access.
        $pairs = DB::table('batch_assignments')
            ->join('poultry_batches', 'poultry_batches.id', '=', 'batch_assignments.poultry_batch_id')
            ->join('users', 'users.id', '=', 'batch_assignments.user_id')
            ->where('users.role', UserRole::Flockman->value)
            ->select(
                'poultry_batches.poultry_house_id',
                'batch_assignments.user_id',
            )
            ->distinct()
            ->get();

        $now = now();
        foreach ($pairs as $pair) {
            DB::table('house_assignments')->insertOrIgnore([
                'poultry_house_id' => $pair->poultry_house_id,
                'user_id' => $pair->user_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Align growing-batch roster with house staff after backfill.
        $houses = DB::table('house_assignments')
            ->select('poultry_house_id')
            ->distinct()
            ->pluck('poultry_house_id');

        foreach ($houses as $houseId) {
            $staffIds = DB::table('house_assignments')
                ->where('poultry_house_id', $houseId)
                ->pluck('user_id')
                ->all();

            $batchIds = DB::table('poultry_batches')
                ->where('poultry_house_id', $houseId)
                ->where('status', BatchStatus::Growing->value)
                ->pluck('id');

            foreach ($batchIds as $batchId) {
                DB::table('batch_assignments')->where('poultry_batch_id', $batchId)->delete();

                foreach ($staffIds as $userId) {
                    DB::table('batch_assignments')->insert([
                        'poultry_batch_id' => $batchId,
                        'user_id' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('house_assignments');
    }
};
