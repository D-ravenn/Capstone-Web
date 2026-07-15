<?php

namespace Database\Seeders\Demo;

use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoMortalityAnalysisSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $records = MortalityRecord::query()->whereHas('batch', fn ($q) => $q->where('batch_code', 'like', 'DEMO-G-%'))->latest('record_date')->take(3)->get();
        foreach ($records->values() as $index => $record) {
            $risk = ['low', 'moderate', 'high'][$index];
            MortalityAnalysis::query()->updateOrCreate(['mortality_record_id' => $record->id], [
                'mortality_record_image_id' => $record->images()->value('id'),
                'analysis_summary' => "Advisory {$risk}-risk mortality trend based on recorded demo counts and environmental observations.",
                'recommendations' => 'Review daily records, ventilation, water access, and consult qualified farm personnel where needed.',
                'confidence_score' => 68 + ($index * 9), 'risk_level' => $risk, 'trend_indicator' => ['stable', 'rising', 'elevated'][$index],
                'metrics' => ['daily_deaths' => $record->death_count, 'source' => 'deterministic demo dataset'],
                'disclaimer' => MortalityAnalysis::DISCLAIMER, 'analyzed_by' => $manager->id,
            ]);
        }
    }
}
