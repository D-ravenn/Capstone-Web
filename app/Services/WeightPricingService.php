<?php

namespace App\Services;

use App\Models\WeightPricingBracket;

class WeightPricingService
{
    /**
     * @return \Illuminate\Support\Collection<int, WeightPricingBracket>
     */
    public function brackets()
    {
        return WeightPricingBracket::query()->orderBy('sort_order')->orderBy('min_weight_kg')->get();
    }

    public function ensureDefaults(): void
    {
        if (WeightPricingBracket::query()->exists()) {
            return;
        }

        $defaults = [
            ['label' => 'Below 1.5 kg', 'min' => 0, 'max' => 1.499, 'price' => 95],
            ['label' => '1.5 – 1.8 kg', 'min' => 1.5, 'max' => 1.799, 'price' => 108],
            ['label' => '1.8 – 2.0 kg', 'min' => 1.8, 'max' => 1.999, 'price' => 118],
            ['label' => 'Above 2.0 kg', 'min' => 2.0, 'max' => null, 'price' => 125],
        ];

        foreach ($defaults as $i => $row) {
            WeightPricingBracket::query()->create([
                'label' => $row['label'],
                'min_weight_kg' => $row['min'],
                'max_weight_kg' => $row['max'],
                'price_per_kg' => $row['price'],
                'sort_order' => $i,
            ]);
        }
    }

    public function bracketForWeight(float $weightKg): ?WeightPricingBracket
    {
        return $this->brackets()->first(fn (WeightPricingBracket $b) => $b->matchesWeight($weightKg));
    }

    public function categoryLabel(float $weightKg): string
    {
        return $this->bracketForWeight($weightKg)?->label ?? 'Unclassified';
    }

    public function pricePerKg(float $weightKg): float
    {
        return (float) ($this->bracketForWeight($weightKg)?->price_per_kg ?? 0);
    }

    public function estimateRevenue(float $totalKg, float $avgWeightKg): float
    {
        $price = $this->pricePerKg($avgWeightKg);

        return round($totalKg * $price, 2);
    }
}
