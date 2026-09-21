<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WeightPricingBracket;
use App\Services\WeightPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeightPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_save_single_weight_and_range_brackets(): void
    {
        $manager = User::factory()->manager()->create();
        app(WeightPricingService::class)->ensureDefaults();

        $existing = WeightPricingBracket::query()->orderBy('sort_order')->first();

        $this->actingAs($manager)->put(route('web.weight-pricing.update'), [
            'brackets' => [
                [
                    'id' => $existing->id,
                    'min_weight_kg' => '1',
                    'max_weight_kg' => 'single',
                    'price_per_kg' => '90',
                ],
                [
                    'min_weight_kg' => '1.75',
                    'max_weight_kg' => '2.25',
                    'price_per_kg' => '110',
                ],
                [
                    'min_weight_kg' => '2.5',
                    'max_weight_kg' => 'above',
                    'price_per_kg' => '125',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('weight_pricing_brackets', 3);
        $this->assertDatabaseHas('weight_pricing_brackets', [
            'label' => '1 kg',
            'min_weight_kg' => 1,
            'max_weight_kg' => 1,
            'price_per_kg' => 90,
        ]);
        $this->assertDatabaseHas('weight_pricing_brackets', [
            'label' => '1.75 – 2.25 kg',
            'min_weight_kg' => 1.75,
            'max_weight_kg' => 2.25,
            'price_per_kg' => 110,
        ]);
        $this->assertDatabaseHas('weight_pricing_brackets', [
            'label' => '2.5 kg and above',
            'min_weight_kg' => 2.5,
            'max_weight_kg' => null,
            'price_per_kg' => 125,
        ]);
    }
}
