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
            ['label' => '0 – 1.5 kg', 'min' => 0, 'max' => 1.5, 'price' => 95],
            ['label' => '1.5 – 2 kg', 'min' => 1.5, 'max' => 2, 'price' => 108],
            ['label' => '2 kg and above', 'min' => 2, 'max' => null, 'price' => 125],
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

    /**
     * Suggested kg values for the picker. Any number can still be typed.
     *
     * @return list<string>
     */
    public function kgOptions(): array
    {
        return ['1', '1.5', '2', '2.5', '3', '3.5', '4', '4.5', '5'];
    }

    /**
     * @param  list<array{id?: mixed, min_weight_kg: mixed, max_weight_kg?: mixed, price_per_kg: mixed}>  $rows
     */
    public function syncBrackets(array $rows): void
    {
        $keepIds = [];

        foreach ($rows as $i => $row) {
            [$min, $max] = $this->resolveWeights($row);
            $payload = [
                'label' => WeightPricingBracket::makeLabel($min, $max),
                'min_weight_kg' => $min,
                'max_weight_kg' => $max,
                'price_per_kg' => $row['price_per_kg'],
                'sort_order' => $i,
            ];

            $existing = ! empty($row['id'])
                ? WeightPricingBracket::query()->find($row['id'])
                : null;

            if ($existing) {
                $existing->update($payload);
                $keepIds[] = $existing->id;
                continue;
            }

            $keepIds[] = WeightPricingBracket::query()->create($payload)->id;
        }

        if ($keepIds === []) {
            return;
        }

        WeightPricingBracket::query()->whereNotIn('id', $keepIds)->delete();
    }

    /**
     * @param  array{min_weight_kg: mixed, max_weight_kg?: mixed}  $row
     * @return array{0: float, 1: float|null}
     */
    public function resolveWeights(array $row): array
    {
        $min = (float) $row['min_weight_kg'];
        $maxRaw = $row['max_weight_kg'] ?? 'single';

        if ($maxRaw === 'single' || $maxRaw === '' || $maxRaw === null) {
            return [$min, $min];
        }

        if ($maxRaw === 'above') {
            return [$min, null];
        }

        return [$min, (float) $maxRaw];
    }
}
