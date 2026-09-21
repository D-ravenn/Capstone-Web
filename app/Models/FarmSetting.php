<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class FarmSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string>
     */
    public static function thresholdDefaults(): array
    {
        return [
            'mortality_daily_threshold' => '90',
            'mortality_sustained_threshold' => '90',
            'mortality_sustained_days' => '2',
            'weight_interval_days' => '4',
            'manure_default_unit_price' => '80',
            'temp_min' => '20',
            'temp_max' => '34',
            'humidity_min' => '40',
            'humidity_max' => '80',
            'visitor_max_hours' => '4',
            'harvest_age_days' => '35',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function generalDefaults(): array
    {
        return [
            'farm_name' => 'Riamel Poultry Farm',
            'integrator_name' => 'Vitarich',
            'farm_address' => 'Kidapawan City',
            'farm_contact_number' => '',
            'farm_logo_path' => '',
            'system_description' => 'Operational poultry farm management for Riamel Poultry Farm.',
            'default_harvest_age_days' => '35',
            'default_pagination_size' => '30',
            // Tests use config app timezone so alert "today" matches record_date factories.
            'timezone' => app()->environment('testing')
                ? (string) config('app.timezone', 'UTC')
                : 'Asia/Manila',
            'date_format' => 'F j, Y',
            'notify_manager_high_mortality' => '1',
            'notify_secretary_low_inventory' => '1',
            'notify_environmental_anomalies' => '1',
            'notify_batch_harvest_age' => '1',
            'notify_visitor_overstay' => '1',
            ...static::inventoryCategoryColorDefaults(),
        ];
    }

    /**
     * Default pill colors for inventory category badges (dark navy style).
     *
     * @return array<string, string>
     */
    public static function inventoryCategoryColorDefaults(): array
    {
        return [
            'inventory_category_color_feed' => '#0F172A',
            'inventory_category_color_medicine' => '#1E3A5F',
            'inventory_category_color_supply' => '#334155',
        ];
    }

    /**
     * @return array<string, string> category value => hex color
     */
    public static function inventoryCategoryColors(): array
    {
        $colors = [];
        foreach (static::inventoryCategoryColorDefaults() as $key => $default) {
            $category = str_replace('inventory_category_color_', '', $key);
            $colors[$category] = static::inventoryCategoryColor($category);
        }

        return $colors;
    }

    public static function inventoryCategoryColor(string $category): string
    {
        $key = 'inventory_category_color_'.$category;
        $defaults = static::inventoryCategoryColorDefaults();
        $value = (string) static::getValue($key, $defaults[$key] ?? '#0F172A');

        return static::normalizeHexColor($value) ?? ($defaults[$key] ?? '#0F172A');
    }

    public static function contrastingTextColor(string $hex): string
    {
        $normalized = static::normalizeHexColor($hex) ?? '#0F172A';
        $raw = ltrim($normalized, '#');
        $r = hexdec(substr($raw, 0, 2));
        $g = hexdec(substr($raw, 2, 2));
        $b = hexdec(substr($raw, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.55 ? '#111827' : '#FFFFFF';
    }

    public static function normalizeHexColor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        if (preg_match('/^#([0-9A-Fa-f]{6})$/', $value, $matches) === 1) {
            return '#'.strtoupper($matches[1]);
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return array_merge(static::thresholdDefaults(), static::generalDefaults());
    }

    public static function ensureDefaults(): void
    {
        foreach (static::defaults() as $key => $value) {
            static::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('farm_settings');
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = Cache::remember('farm_settings', 60, function () {
            return static::query()->pluck('value', 'key')->all();
        });

        return $settings[$key] ?? ($default ?? (static::defaults()[$key] ?? null));
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('farm_settings');
    }

    public static function defaultLogoAsset(): string
    {
        return 'images/riamel-logo.jpg';
    }

    /**
     * Uploaded farm logo when set; otherwise the owner brand mark (yellow/green).
     */
    public static function logoUrl(): string
    {
        $path = static::getValue('farm_logo_path');

        if ($path && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return asset(static::defaultLogoAsset());
    }

    /**
     * Absolute filesystem path for PDF/DomPDF embeds.
     */
    public static function logoPublicPath(): string
    {
        $path = static::getValue('farm_logo_path');

        if ($path && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        return public_path(static::defaultLogoAsset());
    }

    /**
     * @return array<string, string>
     */
    public static function timezoneOptions(): array
    {
        return [
            'Asia/Manila' => 'Asia/Manila (Philippines)',
            'Asia/Singapore' => 'Asia/Singapore',
            'UTC' => 'UTC',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function dateFormatOptions(): array
    {
        return [
            'F j, Y' => 'Month Day, Year',
            'M j, Y' => 'Mon Day, Year',
            'Y-m-d' => 'Year-Month-Day',
        ];
    }

    /**
     * @return list<int>
     */
    public static function paginationSizeOptions(): array
    {
        return [15, 25, 30, 50, 100];
    }

    /**
     * @return list<array{key: string, label: string, description: string}>
     */
    public static function notificationToggleFields(): array
    {
        return [
            [
                'key' => 'notify_manager_high_mortality',
                'label' => 'Notify manager on high mortality',
                'description' => 'Send alerts when daily mortality exceeds the farm threshold.',
            ],
            [
                'key' => 'notify_secretary_low_inventory',
                'label' => 'Notify secretary on low inventory',
                'description' => 'Alert when feed, medicine, or supplies fall below reorder levels.',
            ],
            [
                'key' => 'notify_environmental_anomalies',
                'label' => 'Notify on environmental anomalies',
                'description' => 'Alert when temperature or humidity readings are outside safe ranges.',
            ],
            [
                'key' => 'notify_batch_harvest_age',
                'label' => 'Notify when a batch reaches harvest age',
                'description' => 'Remind staff when a growing batch reaches the harvest alert age.',
            ],
            [
                'key' => 'notify_visitor_overstay',
                'label' => 'Notify when visitors exceed allowed duration',
                'description' => 'Alert when a visitor remains on site longer than the overstay limit.',
            ],
        ];
    }

    public static function mortalityThreshold(): int
    {
        return (int) static::getValue('mortality_daily_threshold', 90);
    }

    public static function mortalitySustainedThreshold(): int
    {
        return (int) static::getValue('mortality_sustained_threshold', 90);
    }

    public static function mortalitySustainedDays(): int
    {
        $days = (int) static::getValue('mortality_sustained_days', 2);

        return in_array($days, [2, 3], true) ? $days : 2;
    }

    public static function weightIntervalDays(): int
    {
        return max(1, (int) static::getValue('weight_interval_days', 4));
    }

    public static function manureDefaultUnitPrice(): float
    {
        return (float) static::getValue('manure_default_unit_price', 80);
    }

    public static function tempMin(): float
    {
        return (float) static::getValue('temp_min', 20);
    }

    public static function tempMax(): float
    {
        return (float) static::getValue('temp_max', 34);
    }

    public static function humidityMin(): float
    {
        return (float) static::getValue('humidity_min', 40);
    }

    public static function humidityMax(): float
    {
        return (float) static::getValue('humidity_max', 80);
    }

    public static function visitorMaxHours(): int
    {
        return (int) static::getValue('visitor_max_hours', 4);
    }

    public static function harvestAgeDays(): int
    {
        return (int) static::getValue('harvest_age_days', 35);
    }

    /**
     * Authoritative farm timezone for operational alert windows (missing feed "today", overstay, etc.).
     */
    public static function timezone(): string
    {
        $tz = (string) static::getValue('timezone', config('app.timezone', 'UTC'));

        return $tz !== '' ? $tz : (string) config('app.timezone', 'UTC');
    }

    public static function now(): \Illuminate\Support\Carbon
    {
        return now(static::timezone());
    }
}
