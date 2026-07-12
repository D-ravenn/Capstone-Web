<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\PoultryBatch;
use App\Services\BatchDailyLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchDailyLogController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly BatchDailyLogService $dailyLogService,
    ) {}

    public function show(Request $request, PoultryBatch $poultryBatch): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $poultryBatch->load(['poultryHouse', 'flockmen']);

        return view('web.poultry-batches.daily-log', $this->dailyLogService->forBatch($poultryBatch));
    }
}
