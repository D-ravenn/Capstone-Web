<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\FarmSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RulesThresholdsController extends Controller
{
    use BlocksFlockmanAccess;

    public function edit(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        FarmSetting::ensureDefaults();

        $settings = [];
        foreach (array_keys(FarmSetting::thresholdDefaults()) as $key) {
            $settings[$key] = FarmSetting::getValue($key);
        }

        return view('web.rules-thresholds.edit', [
            'settings' => $settings,
            'canEdit' => $request->user()?->isManager() ?? false,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()?->isManager()) {
            return back()->with('error', 'Only the farm manager can update operational thresholds.');
        }

        $validated = $request->validate([
            'mortality_daily_threshold' => ['required', 'integer', 'min:1', 'max:1000'],
            'mortality_sustained_threshold' => ['required', 'integer', 'min:1', 'max:1000'],
            'mortality_sustained_days' => ['required', 'integer', Rule::in([2, 3])],
            'weight_interval_days' => ['required', 'integer', 'min:1', 'max:14'],
            'manure_default_unit_price' => ['required', 'numeric', 'min:0'],
            'temp_min' => ['required', 'numeric', 'min:0', 'max:50'],
            'temp_max' => ['required', 'numeric', 'min:0', 'max:50', 'gte:temp_min'],
            'humidity_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'humidity_max' => ['required', 'numeric', 'min:0', 'max:100', 'gte:humidity_min'],
            'visitor_max_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'harvest_age_days' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        foreach ($validated as $key => $value) {
            FarmSetting::setValue($key, $value);
        }

        return redirect()->route('web.rules-thresholds.edit')
            ->with('success', 'Operational thresholds updated.');
    }
}
