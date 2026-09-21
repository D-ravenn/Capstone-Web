<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Requests\PoultryBatch\HarvestBatchRequest;
use App\Http\Requests\Weight\StoreWeightRecordRequest;
use App\Models\PoultryBatch;
use App\Services\HarvestBatchService;
use App\Services\WeightPricingService;
use App\Services\WeightRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeightRecordController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly WeightPricingService $weightPricing,
        private readonly WeightRecordService $weightRecords,
        private readonly HarvestBatchService $harvestBatchService,
    ) {}

    public function create(Request $request, PoultryBatch $poultryBatch): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $poultryBatch->isGrowing()) {
            return redirect()->route('web.poultry-batches.show', $poultryBatch)
                ->with('error', 'Weight can only be recorded for growing batches.');
        }

        return view('web.weight-records.create', [
            'batch' => $poultryBatch->load('poultryHouse'),
            'recentWeights' => $poultryBatch->weightRecords()->latest('record_date')->limit(10)->get(),
        ]);
    }

    public function store(StoreWeightRecordRequest $request, PoultryBatch $poultryBatch): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $poultryBatch->isGrowing()) {
            return back()->with('error', 'Weight can only be recorded for growing batches.');
        }

        $this->weightRecords->create([
            'poultry_batch_id' => $poultryBatch->id,
            'record_date' => $request->validated('record_date'),
            'avg_weight_kg' => $request->validated('avg_weight_kg'),
            'birds_weighed' => $request->validated('birds_weighed'),
            'remarks' => $request->validated('remarks'),
        ], $request->user());

        return redirect()->route('web.poultry-batches.show', $poultryBatch)
            ->with('success', 'Weight record saved.');
    }

    public function harvestForm(Request $request, PoultryBatch $poultryBatch): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can record harvest.');
        }

        if (! $poultryBatch->isGrowing()) {
            return redirect()->route('web.poultry-batches.show', $poultryBatch);
        }

        $this->weightPricing->ensureDefaults();

        return view('web.poultry-batches.harvest', [
            'batch' => $poultryBatch->load('poultryHouse'),
            'brackets' => $this->weightPricing->brackets(),
        ]);
    }

    public function harvest(HarvestBatchRequest $request, PoultryBatch $poultryBatch): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can harvest batches.');
        }

        if (! $poultryBatch->isGrowing()) {
            return back()->with('error', 'Only growing batches can be harvested.');
        }

        $this->harvestBatchService->harvest($poultryBatch, $request->validated());

        return redirect()->route('web.poultry-batches.show', $poultryBatch)
            ->with('success', 'Batch harvest recorded. Record Vitarich settlement separately under Finance when payment is confirmed.');
    }
}
