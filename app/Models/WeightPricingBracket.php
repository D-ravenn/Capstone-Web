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
}
