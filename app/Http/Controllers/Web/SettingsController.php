<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\FarmSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    use BlocksFlockmanAccess;

    public function edit(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        FarmSetting::ensureDefaults();

        $settings = [];
        foreach (array_keys(FarmSetting::generalDefaults()) as $key) {
            $settings[$key] = FarmSetting::getValue($key);
        }

        $user = $request->user();

        return view('web.settings.edit', [
            'settings' => $settings,
            'canEdit' => $user?->isManager() ?? false,
            'user' => $user,
            'timezones' => FarmSetting::timezoneOptions(),
            'dateFormats' => FarmSetting::dateFormatOptions(),
            'paginationSizes' => FarmSetting::paginationSizeOptions(),
            'notificationToggles' => FarmSetting::notificationToggleFields(),
            'logoUrl' => FarmSetting::logoUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()?->isManager()) {
            return back()->with('error', 'Only the farm manager can update farm and system settings.');
        }

        $validated = $request->validate([
            'farm_name' => ['required', 'string', 'max:120'],
            'integrator_name' => ['required', 'string', 'max:120'],
            'farm_address' => ['required', 'string', 'max:255'],
            'farm_contact_number' => ['nullable', 'string', 'max:40'],
            'system_description' => ['nullable', 'string', 'max:500'],
            'farm_logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'default_harvest_age_days' => ['required', 'integer', 'min:1', 'max:120'],
            'default_pagination_size' => ['required', 'integer', Rule::in(FarmSetting::paginationSizeOptions())],
            'timezone' => ['required', 'string', Rule::in(array_keys(FarmSetting::timezoneOptions()))],
            'date_format' => ['required', 'string', Rule::in(array_keys(FarmSetting::dateFormatOptions()))],
            ...collect(FarmSetting::notificationToggleFields())->mapWithKeys(
                fn (array $field) => [$field['key'] => ['required', Rule::in(['0', '1'])]]
            )->all(),
            ...collect(array_keys(FarmSetting::inventoryCategoryColorDefaults()))->mapWithKeys(
                fn (string $key) => [$key => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/']]
            )->all(),
        ]);

        foreach (array_keys(FarmSetting::inventoryCategoryColorDefaults()) as $colorKey) {
            if (isset($validated[$colorKey])) {
                $validated[$colorKey] = FarmSetting::normalizeHexColor($validated[$colorKey])
                    ?? FarmSetting::inventoryCategoryColorDefaults()[$colorKey];
            }
        }

        if ($request->hasFile('farm_logo')) {
            $path = $request->file('farm_logo')->store('farm', 'public');
            $previous = FarmSetting::getValue('farm_logo_path');

            if ($previous && Storage::disk('public')->exists($previous)) {
                Storage::disk('public')->delete($previous);
            }

            FarmSetting::setValue('farm_logo_path', $path);
        }

        foreach (array_keys(FarmSetting::generalDefaults()) as $key) {
            if ($key === 'farm_logo_path') {
                continue;
            }

            if (array_key_exists($key, $validated)) {
                FarmSetting::setValue($key, $validated[$key]);
            }
        }

        return redirect()->route('web.settings.edit')
            ->with('success', 'Farm and system settings saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('web.settings.edit')
            ->with('success', 'Password updated successfully.');
    }
}
