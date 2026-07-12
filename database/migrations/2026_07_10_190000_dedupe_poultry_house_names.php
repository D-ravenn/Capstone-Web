<?php

use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = PoultryHouse::query()
            ->selectRaw('LOWER(name) as normalized_name')
            ->groupBy('normalized_name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('normalized_name');

        foreach ($duplicates as $normalized) {
            $houses = PoultryHouse::query()
                ->whereRaw('LOWER(name) = ?', [$normalized])
                ->orderBy('id')
                ->get();

            $keeper = $houses->first();

            foreach ($houses->skip(1) as $duplicate) {
                PoultryBatch::query()
                    ->where('poultry_house_id', $duplicate->id)
                    ->update(['poultry_house_id' => $keeper->id]);

                $duplicate->delete();
            }
        }
    }

    public function down(): void
    {
        // Irreversible data cleanup.
    }
};
