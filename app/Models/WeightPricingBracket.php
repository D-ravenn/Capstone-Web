<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'label',
    'min_weight_kg',
    'max_weight_kg',
    'price_per_kg',
    'sort_order',
])]
class WeightPricingBracket extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_weight_kg' => 'float',
            'max_weight_kg' => 'float',
            'price_per_kg' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function matchesWeight(float $weightKg): bool
    {
        if ($weightKg < $this->min_weight_kg) {
            return false;
        }

        if ($this->max_weight_kg !== null && $weightKg > $this->max_weight_kg) {
            return false;
        }

        return true;
    }

    public function isSingleWeight(): bool
    {
        return $this->max_weight_kg !== null
            && abs((float) $this->max_weight_kg - (float) $this->min_weight_kg) < 0.0001;
    }

    public function isOpenEnded(): bool
    {
        return $this->max_weight_kg === null;
    }

    public function maxMode(): string
    {
        if ($this->isOpenEnded()) {
            return 'above';
        }

        if ($this->isSingleWeight()) {
            return 'single';
        }

        return self::formatKgValue((float) $this->max_weight_kg);
    }

    public function rangeLabel(): string
    {
        $min = self::formatKgValue((float) $this->min_weight_kg);

        if ($this->isOpenEnded()) {
            return $min.' kg and above';
        }

        if ($this->isSingleWeight()) {
            return $min.' kg';
        }

        return $min.' – '.self::formatKgValue((float) $this->max_weight_kg).' kg';
    }

    public static function formatKgValue(float $kg): string
    {
        $formatted = rtrim(rtrim(sprintf('%.3f', $kg), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    public static function makeLabel(float $minKg, ?float $maxKg): string
    {
        $min = self::formatKgValue($minKg);

        if ($maxKg === null) {
            return $min.' kg and above';
        }

        if (abs($maxKg - $minKg) < 0.0001) {
            return $min.' kg';
        }

        return $min.' – '.self::formatKgValue($maxKg).' kg';
    }
}
