<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\WeightPricingBracket;
use App\Services\WeightPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeightPricingController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly WeightPricingService $weightPricing,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can edit weight pricing.');
        }

        $this->weightPricing->ensureDefaults();

        return view('web.weight-pricing.index', [
            'brackets' => $this->weightPricing->brackets(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can edit weight pricing.');
        }

        $validated = $request->validate([
            'brackets' => ['required', 'array'],
            'brackets.*.id' => ['required', 'exists:weight_pricing_brackets,id'],
            'brackets.*.label' => ['required', 'string', 'max:80'],
            'brackets.*.min_weight_kg' => ['required', 'numeric', 'min:0'],
            'brackets.*.max_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'brackets.*.price_per_kg' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($validated['brackets'] as $i => $row) {
            WeightPricingBracket::query()->where('id', $row['id'])->update([
                'label' => $row['label'],
                'min_weight_kg' => $row['min_weight_kg'],
                'max_weight_kg' => $row['max_weight_kg'] ?: null,
                'price_per_kg' => $row['price_per_kg'],
                'sort_order' => $i,
            ]);
        }

        return back()->with('success', 'Weight pricing brackets updated.');
    }
}
