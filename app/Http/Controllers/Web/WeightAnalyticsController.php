<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Services\WeightAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeightAnalyticsController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly WeightAnalyticsService $weightAnalytics,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $houseId = $request->filled('house_id') ? (int) $request->integer('house_id') : null;
        $batchId = $request->filled('batch_id') ? (int) $request->integer('batch_id') : null;
        $compareBatchId = $request->filled('compare_batch_id') ? (int) $request->integer('compare_batch_id') : null;

        return view('web.weight-analytics.index', [
            'data' => $this->weightAnalytics->pageData($houseId, $batchId, $compareBatchId),
            'houses' => PoultryHouse::query()->orderBy('name')->get(['id', 'name']),
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->limit(50)->get(['id', 'batch_code']),
            'filters' => $request->only(['house_id', 'batch_id', 'compare_batch_id']),
        ]);
    }
}
