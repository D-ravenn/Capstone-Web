<?php

namespace App\Http\Controllers\Web;

use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Requests\PoultryBatch\HarvestBatchRequest;
use App\Http\Requests\Weight\StoreWeightRecordRequest;
use App\Models\FinancialTransaction;
use App\Models\PoultryBatch;
use App\Models\WeightRecord;
use App\Services\NotificationService;
use App\Services\WeightPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeightRecordController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly WeightPricingService $weightPricing,
        private readonly NotificationService $notificationService,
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

        $avg = (float) $request->validated('avg_weight_kg');
        $birds = $request->integer('birds_weighed') ?: $poultryBatch->current_population;
        $category = $this->weightPricing->categoryLabel($avg);

        WeightRecord::query()->create([
            'poultry_batch_id' => $poultryBatch->id,
            'record_date' => $request->validated('record_date'),
            'avg_weight_kg' => $avg,
            'birds_weighed' => $birds,
            'estimated_total_kg' => round($avg * $birds, 2),
            'weight_category' => $category,
            'remarks' => $request->validated('remarks'),
            'recorded_by' => $request->user()->id,
        ]);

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

        $validated = $request->validated();
        $birds = (int) $validated['birds_harvested'];
        $avgWeight = (float) $validated['avg_harvest_weight_kg'];
        $totalKg = round($birds * $avgWeight, 2);
        $pricePerKg = (float) ($validated['harvest_price_per_kg'] ?? $this->weightPricing->pricePerKg($avgWeight));
        $revenue = round($totalKg * $pricePerKg, 2);

        $poultryBatch->update([
            'status' => \App\Enums\BatchStatus::Harvested,
            'harvest_date' => $validated['harvest_date'],
            'harvest_buyer' => $validated['harvest_buyer'] ?? 'Vitarich',
            'birds_harvested' => $birds,
            'avg_harvest_weight_kg' => $avgWeight,
            'total_harvest_kg' => $totalKg,
            'harvest_price_per_kg' => $pricePerKg,
            'estimated_harvest_revenue' => $revenue,
            'expected_harvest_date' => $poultryBatch->expected_harvest_date ?? $validated['harvest_date'],
        ]);

        FinancialTransaction::query()->create([
            'entry_type' => FinancialEntryType::Revenue->value,
            'category' => RevenueCategory::VitarichSales->value,
            'amount' => $revenue,
            'description' => "Vitarich harvest — {$poultryBatch->batch_code} ({$totalKg} kg @ ₱{$pricePerKg}/kg)",
            'transaction_date' => $validated['harvest_date'],
            'poultry_batch_id' => $poultryBatch->id,
            'recorded_by' => $request->user()->id,
        ]);

        $this->notificationService->resolveBatchLifecycleAlerts($poultryBatch->id);

        return redirect()->route('web.poultry-batches.show', $poultryBatch)
            ->with('success', 'Batch harvested and Vitarich revenue recorded.');
    }
}
