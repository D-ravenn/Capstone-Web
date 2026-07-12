<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Str;

class ReportFormatter
{
    public static function money(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return '₱'.number_format((float) $value, 2);
    }

    public static function weight(float|int|string|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return number_format((float) $value, $decimals).' kg';
    }

    public static function population(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return number_format((float) $value, 0).' birds';
    }

    public static function percent(float|int|string|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return number_format((float) $value, $decimals).'%';
    }

    public static function quantity(float|int|string|null $value, ?string $unit = null, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $formatted = number_format((float) $value, $decimals);

        return $unit ? $formatted.' '.$unit : $formatted;
    }

    public static function date(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        try {
            if ($value instanceof Carbon) {
                return $value->format('F j, Y');
            }

            return Carbon::parse((string) $value)->format('F j, Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function datetime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        try {
            if ($value instanceof Carbon) {
                return $value->format('F j, Y g:i A');
            }

            return Carbon::parse((string) $value)->format('F j, Y g:i A');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function boolean(mixed $value): string
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
    }

    public static function label(string $key): string
    {
        return match ($key) {
            'batch_code' => 'Batch code',
            'house_name' => 'Poultry house',
            'record_date' => 'Record date',
            'death_count' => 'Deaths',
            'photo_count' => 'Photos',
            'item_name' => 'Item',
            'current_stock' => 'Current stock',
            'reorder_level' => 'Reorder level',
            'critical_level' => 'Critical level',
            'expires_at' => 'Expiry date',
            'days_remaining' => 'Days remaining',
            'is_low_stock' => 'Low stock',
            'is_critical' => 'Critical',
            'stock_after' => 'Stock after',
            'recorded_by' => 'Recorded by',
            'registered_by' => 'Registered by',
            'visitor_name' => 'Visitor',
            'visit_date' => 'Visit date',
            'time_in' => 'Time in',
            'time_out' => 'Time out',
            'vehicle_info' => 'Vehicle',
            'qr_code' => 'QR code',
            'avg_weight_kg' => 'Average weight',
            'estimated_total_kg' => 'Estimated total weight',
            'sample_size' => 'Sample size',
            'weight_category' => 'Weight category',
            'mortality_rate_percent' => 'Mortality rate',
            'mortality_count' => 'Mortality',
            'mortality_photo_count' => 'Mortality photos',
            'feed_consumed' => 'Feed consumed',
            'medicine_usage' => 'Medicine usage',
            'bird_count' => 'Bird count',
            'current_population' => 'Current population',
            'arrival_date' => 'Arrival date',
            'expected_harvest_date' => 'Expected harvest',
            'transaction_date' => 'Transaction date',
            'buyer_name' => 'Buyer',
            'unit_price' => 'Unit price',
            'environmental_conditions' => 'Conditions',
            default => Str::headline(str_replace('_', ' ', $key)),
        };
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    public static function formatCell(mixed $value, string $type = 'text', ?string $unit = null): string
    {
        return match ($type) {
            'money' => self::money($value),
            'weight' => self::weight($value),
            'population' => self::population($value),
            'percent' => self::percent($value),
            'date' => self::date($value),
            'datetime' => self::datetime($value),
            'boolean' => self::boolean($value),
            'quantity' => self::quantity($value, $unit),
            'integer' => $value === null || $value === '' ? '—' : number_format((float) $value, 0),
            default => $value === null || $value === '' ? '—' : (string) $value,
        };
    }
}
