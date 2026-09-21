<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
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
            'kgOptions' => $this->weightPricing->kgOptions(),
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
            'brackets' => ['required', 'array', 'min:1'],
            'brackets.*.id' => ['nullable', 'integer', 'exists:weight_pricing_brackets,id'],
            'brackets.*.min_weight_kg' => ['required', 'numeric', 'min:0'],
            'brackets.*.max_weight_kg' => ['nullable', 'string'],
            'brackets.*.price_per_kg' => ['required', 'numeric', 'min:0'],
        ]);

        $errors = [];
        foreach ($validated['brackets'] as $i => $row) {
            $maxRaw = $row['max_weight_kg'] ?? 'single';
            if (in_array($maxRaw, ['single', 'above', '', null], true)) {
                continue;
            }
            if (! is_numeric($maxRaw)) {
                $errors["brackets.$i.max_weight_kg"] = 'Choose a valid max weight.';
                continue;
            }
            if ((float) $maxRaw < (float) $row['min_weight_kg']) {
                $errors["brackets.$i.max_weight_kg"] = 'Max weight must be at least the first weight.';
            }
        }

        if ($errors !== []) {
            return back()->withErrors($errors)->withInput();
        }

        $this->weightPricing->syncBrackets($validated['brackets']);

        return back()->with('success', 'Weight pricing brackets updated.');
    }
}
