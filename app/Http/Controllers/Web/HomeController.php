<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function landing(): View
    {
        $today = now()->toDateString();

        $dailyRecords = MortalityRecord::query()->whereDate('record_date', $today)->count()
            + FeedRecord::query()->whereDate('record_date', $today)->count()
            + FarmObservation::query()->whereDate('record_date', $today)->count();

        $broilers = (int) PoultryBatch::query()->active()->sum('current_population');
        if ($broilers <= 0) {
            $broilers = (int) PoultryBatch::query()->active()->sum('bird_count');
        }

        return view('landing', [
            'stats' => [
                'broilers' => max($broilers, 0),
                'houses' => PoultryHouse::query()->notArchived()->count(),
                'active_batches' => PoultryBatch::query()->active()->count(),
                'daily_records' => $dailyRecords,
                'inventory_items' => InventoryItem::query()->count(),
            ],
        ]);
    }
}
