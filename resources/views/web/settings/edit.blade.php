@extends('layouts.admin')

@section('title', 'Settings — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header title="Settings">
        @if ($canEdit)
            <x-slot:actions>
                <button
                    type="submit"
                    form="settings-form"
                    id="settings-save-btn"
                    class="btn btn-outline settings-save-btn is-saved"
                    disabled
                    aria-live="polite"
                >
                    Saved
                </button>
            </x-slot:actions>
        @endif
    </x-page.header>

    <p class="settings-note">
        Alert thresholds and monitoring rules are managed separately under
        <a href="{{ route('web.rules-thresholds.edit') }}">Farm rules & thresholds</a>.
    </p>

    <form
        id="settings-form"
        method="POST"
        action="{{ route('web.settings.update') }}"
        enctype="multipart/form-data"
        class="settings-sections"
        data-guard-unsaved
        data-loading
        data-loading-label="Saving settings…"
        data-settings-form
        data-start-dirty="{{ $errors->any() ? '1' : '0' }}"
    >
        @csrf
        @method('PUT')

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Farm information</h2>
                <p>Basic details shown across reports and the management portal.</p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="farm_name">Farm name</label>
                    <input id="farm_name" type="text" name="farm_name" class="form-control" value="{{ old('farm_name', $settings['farm_name']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="integrator_name">Integrator / company name</label>
                    <input id="integrator_name" type="text" name="integrator_name" class="form-control" value="{{ old('integrator_name', $settings['integrator_name']) }}" @disabled(! $canEdit) required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="farm_address">Farm address</label>
                    <input id="farm_address" type="text" name="farm_address" class="form-control" value="{{ old('farm_address', $settings['farm_address']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="farm_contact_number">Contact number</label>
                    <input id="farm_contact_number" type="text" name="farm_contact_number" class="form-control" placeholder="+63 XXX XXX XXXX" value="{{ old('farm_contact_number', $settings['farm_contact_number']) }}" @disabled(! $canEdit)>
                </div>
            </div>
            <div class="form-group">
                <label for="system_description">System description (optional)</label>
                <textarea id="system_description" name="system_description" class="form-control textarea" placeholder="Short description for staff and reports" @disabled(! $canEdit)>{{ old('system_description', $settings['system_description']) }}</textarea>
            </div>

            <div class="form-group">
                <label for="farm_logo" class="field-label">Farm logo (optional)</label>
                <p class="field-hint" style="margin:0 0 0.5rem;">Defaults to the official Riamel yellow &amp; green mark. Upload only if you need a different version.</p>
                @include('web.poultry-houses.partials.photo-upload', [
                    'inputName' => 'farm_logo',
                    'inputId' => 'farm_logo',
                    'previewSrc' => $logoUrl,
                    'previewAlt' => 'Farm logo preview',
                    'maxLabel' => 'JPEG, PNG, or WebP. Max 2 MB.',
                    'ariaLabel' => 'Upload farm logo',
                    'disabled' => ! $canEdit,
                ])
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>System preferences</h2>
                <p>Defaults used when opening lists and planning harvest operations.</p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="default_harvest_age_days">Default harvest age (days)</label>
                    <input id="default_harvest_age_days" type="number" min="1" name="default_harvest_age_days" class="form-control" value="{{ old('default_harvest_age_days', $settings['default_harvest_age_days']) }}" @disabled(! $canEdit) required>
                </div>
                <div class="form-group">
                    <label for="default_pagination_size">Default pagination size</label>
                    <select id="default_pagination_size" name="default_pagination_size" class="form-control" @disabled(! $canEdit) required>
                        @foreach ($paginationSizes as $size)
                            <option value="{{ $size }}" @selected((string) old('default_pagination_size', $settings['default_pagination_size']) === (string) $size)>{{ $size }} rows per page</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="timezone">Timezone</label>
                    <select id="timezone" name="timezone" class="form-control" @disabled(! $canEdit) required>
                        @foreach ($timezones as $value => $label)
                            <option value="{{ $value }}" @selected(old('timezone', $settings['timezone']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_format">Date format</label>
                    <select id="date_format" name="date_format" class="form-control" @disabled(! $canEdit) required>
                        @foreach ($dateFormats as $value => $label)
                            <option value="{{ $value }}" @selected(old('date_format', $settings['date_format']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Inventory category colors</h2>
                <p>Pill colors shown for Feeds, Medicines, and Supplies in inventory tables (web and mobile).</p>
            </div>

            <div class="form-row settings-category-colors">
                @foreach ([
                    'inventory_category_color_feed' => 'Feeds',
                    'inventory_category_color_medicine' => 'Medicines',
                    'inventory_category_color_supply' => 'Supplies',
                ] as $colorKey => $colorLabel)
                    @php
                        $hex = old($colorKey, $settings[$colorKey] ?? '#0F172A');
                        $text = \App\Models\FarmSetting::contrastingTextColor($hex);
                    @endphp
                    <div class="form-group">
                        <label for="{{ $colorKey }}">{{ $colorLabel }}</label>
                        <div class="settings-color-field">
                            <input
                                id="{{ $colorKey }}_picker"
                                type="color"
                                class="settings-color-picker"
                                value="{{ $hex }}"
                                data-color-sync="{{ $colorKey }}"
                                @disabled(! $canEdit)
                                aria-label="{{ $colorLabel }} color picker"
                            >
                            <input
                                id="{{ $colorKey }}"
                                type="text"
                                name="{{ $colorKey }}"
                                class="form-control settings-color-hex"
                                value="{{ $hex }}"
                                pattern="^#[0-9A-Fa-f]{6}$"
                                maxlength="7"
                                placeholder="#0F172A"
                                data-color-hex="{{ $colorKey }}"
                                @disabled(! $canEdit)
                                required
                            >
                            <span
                                class="badge badge-category settings-color-preview"
                                data-color-preview="{{ $colorKey }}"
                                style="background: {{ $hex }}; color: {{ $text }};"
                            >{{ $colorLabel }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="settings-card">
            <div class="settings-card__header">
                <h2>Notification preferences</h2>
                <p>Choose which operational alerts the system should prepare. Delivery rules can be expanded later.</p>
            </div>

            <div class="settings-toggles">
                @foreach ($notificationToggles as $toggle)
                    <label class="settings-toggle">
                        <input type="hidden" name="{{ $toggle['key'] }}" value="0">
                        <input type="checkbox" name="{{ $toggle['key'] }}" value="1"
                               @checked(old($toggle['key'], $settings[$toggle['key']] ?? '1') === '1')
                               @disabled(! $canEdit)>
                        <span class="settings-toggle__track" aria-hidden="true"></span>
                        <span class="settings-toggle__copy">
                            <strong>{{ $toggle['label'] }}</strong>
                            <span>{{ $toggle['description'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </section>

        @unless ($canEdit)
            <p class="muted settings-actions">Only the farm manager can change farm and system settings.</p>
        @endunless
    </form>

    <section class="settings-card settings-card--account">
        <div class="settings-card__header">
            <h2>Account & security</h2>
            <p>Your current login details for this portal.</p>
        </div>

        <dl class="settings-account">
            <div>
                <dt>Name</dt>
                <dd>{{ $user->name }}</dd>
            </div>
            <div>
                <dt>Role</dt>
                <dd>{{ $user->role->label() }}</dd>
            </div>
            <div>
                <dt>Email</dt>
                <dd>{{ $user->email }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('web.settings.password') }}" class="settings-password-form" data-loading data-loading-label="Updating password…">
            @csrf
            @method('PUT')
            <h3>Change password</h3>
            <x-form.field label="Current password" name="current_password" type="password" required autocomplete="current-password" />
            <div class="form-row">
                <x-form.field label="New password" name="password" type="password" required autocomplete="new-password" />
                <x-form.field label="Confirm new password" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>
            <button type="submit" class="btn btn-outline">Update password</button>
        </form>

        <div class="settings-placeholder">
            <button type="button" class="btn btn-outline" disabled title="Coming soon">Logout all sessions</button>
            <span class="help-text">Session logout for all devices will be available in a later update.</span>
        </div>
    </section>
</div>
@endsection

@if ($canEdit)
@push('scripts')
<script src="{{ asset('js/image-preview.js') }}" defer></script>
<script>
(() => {
    const form = document.querySelector('[data-settings-form]');
    const button = document.getElementById('settings-save-btn');
    if (!form || !button) return;

    const serialize = () => {
        const data = new FormData(form);
        const pairs = [];
        for (const [key, value] of data.entries()) {
            if (value instanceof File) {
                pairs.push(`${key}=file:${value.name}:${value.size}:${value.lastModified}`);
            } else {
                pairs.push(`${key}=${String(value)}`);
            }
        }
        return pairs.sort().join('&');
    };

    let baseline = serialize();
    let fileTouched = false;

    const setState = (dirty) => {
        if (dirty) {
            button.disabled = false;
            button.textContent = 'Save changes';
            button.classList.remove('btn-outline', 'is-saved');
            button.classList.add('btn-primary', 'is-dirty');
        } else {
            button.disabled = true;
            button.textContent = 'Saved';
            button.classList.remove('btn-primary', 'is-dirty');
            button.classList.add('btn-outline', 'is-saved');
        }
    };

    const refresh = () => {
        const dirty = fileTouched || serialize() !== baseline;
        setState(dirty);
        form.dataset.dirty = dirty ? '1' : '0';
    };

    form.addEventListener('input', refresh);
    form.addEventListener('change', (event) => {
        if (event.target && event.target.type === 'file') {
            fileTouched = Boolean(event.target.files && event.target.files.length);
        }
        refresh();
    });

    if (form.dataset.startDirty === '1') {
        setState(true);
    } else {
        setState(false);
    }

    const contrastText = (hex) => {
        const raw = String(hex || '').replace('#', '');
        if (raw.length !== 6) return '#FFFFFF';
        const r = parseInt(raw.slice(0, 2), 16);
        const g = parseInt(raw.slice(2, 4), 16);
        const b = parseInt(raw.slice(4, 6), 16);
        const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return luminance > 0.55 ? '#111827' : '#FFFFFF';
    };

    const syncPreview = (key, hex) => {
        const preview = form.querySelector(`[data-color-preview="${key}"]`);
        if (!preview || !/^#[0-9A-Fa-f]{6}$/.test(hex)) return;
        preview.style.background = hex;
        preview.style.color = contrastText(hex);
    };

    form.querySelectorAll('[data-color-sync]').forEach((picker) => {
        const key = picker.getAttribute('data-color-sync');
        const hexInput = form.querySelector(`[data-color-hex="${key}"]`);
        if (!hexInput) return;

        picker.addEventListener('input', () => {
            hexInput.value = String(picker.value || '').toUpperCase();
            syncPreview(key, hexInput.value);
            refresh();
        });

        hexInput.addEventListener('input', () => {
            const value = String(hexInput.value || '').trim();
            if (/^#[0-9A-Fa-f]{6}$/.test(value)) {
                picker.value = value;
                syncPreview(key, value.toUpperCase());
            }
            refresh();
        });
    });
})();
</script>
@endpush
@endif
