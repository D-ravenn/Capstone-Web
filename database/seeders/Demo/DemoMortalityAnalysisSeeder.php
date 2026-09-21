<?php

namespace Database\Seeders\Demo;

use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use Illuminate\Database\Seeder;

class DemoMortalityAnalysisSeeder extends Seeder
{
    public function run(): void
    {
        $manager = DemoContext::manager();
        $records = MortalityRecord::query()
            ->whereHas('batch', fn ($q) => $q->where('batch_code', 'like', 'RM-2607-%'))
            ->orderByDesc('death_count')
            ->orderByDesc('record_date')
            ->take(3)
            ->get();

        foreach ($records->values() as $index => $record) {
            $risk = ['moderate', 'low', 'low'][$index] ?? 'low';
            MortalityAnalysis::query()->updateOrCreate(['mortality_record_id' => $record->id], [
                'mortality_record_image_id' => $record->images()->value('id'),
                'analysis_summary' => "Advisory {$risk}-risk pattern based on recorded counts and house conditions. This is not a diagnosis.",
                'recommendations' => 'Review ventilation, water access, and daily records. Consult qualified farm personnel or a veterinarian if the trend continues.',
                'confidence_score' => 64 + ($index * 8),
                'risk_level' => $risk,
                'trend_indicator' => ['elevated', 'stable', 'stable'][$index] ?? 'stable',
                'metrics' => ['daily_deaths' => $record->death_count, 'source' => 'historical farm records'],
                'disclaimer' => MortalityAnalysis::DISCLAIMER,
                'analyzed_by' => $manager->id,
            ]);
        }
    }
}
