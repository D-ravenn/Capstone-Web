<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FarmSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'mortality_daily_threshold' => '5',
            'temp_min' => '20',
            'temp_max' => '34',
            'humidity_min' => '40',
            'humidity_max' => '80',
            'visitor_max_hours' => '4',
            'harvest_age_days' => '35',
        ];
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

    public static function mortalityThreshold(): int
    {
        return (int) static::getValue('mortality_daily_threshold', 5);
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
}
