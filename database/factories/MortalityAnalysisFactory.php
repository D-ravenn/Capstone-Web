<?php

namespace Database\Factories;

use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MortalityAnalysis>
 */
class MortalityAnalysisFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mortality_record_id' => MortalityRecord::factory(),
            'analysis_summary' => 'Visual indicators suggest possible environmental stress.',
            'recommendations' => 'Increase ventilation and monitor water intake. Consult a veterinarian if mortality continues.',
            'confidence_score' => 72,
            'disclaimer' => MortalityAnalysis::DISCLAIMER,
            'analyzed_by' => User::factory()->manager(),
        ];
    }
}
