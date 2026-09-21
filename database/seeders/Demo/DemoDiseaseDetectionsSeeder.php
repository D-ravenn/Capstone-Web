<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
use App\Enums\DiseaseDetectionStatus;
use App\Models\DiseaseDetection;
use App\Models\PoultryBatch;
use Database\Seeders\Support\DemoImageFactory;
use Illuminate\Database\Seeder;

class DemoDiseaseDetectionsSeeder extends Seeder
{
    public function run(): void
    {
        $manager = DemoContext::manager();
        $batches = PoultryBatch::query()
            ->where('status', BatchStatus::Growing)
            ->orderBy('batch_code')
            ->get();

        $samples = [
            ['healthy', 91.4, 'Visual pattern is consistent with a healthy flock sample. Advisory only.'],
            ['healthy', 86.2, 'No strong visual match to the trained non-healthy classes. Advisory only.'],
            ['cocci', 71.8, 'Possible visual indication of coccidiosis pattern. Confirm with a veterinarian before any action.'],
        ];

        foreach ($samples as $i => [$label, $confidence, $notes]) {
            $batch = $batches->get($i % max(1, $batches->count()));
            if (! $batch) {
                continue;
            }
            [$path, $mime, $size] = DemoImageFactory::storeMortalityImage($batch->batch_code, now()->subDays(2 + $i), $i + 1);
            DiseaseDetection::query()->create([
                'poultry_house_id' => $batch->poultry_house_id,
                'poultry_batch_id' => $batch->id,
                'uploaded_by' => $manager->id,
                'image_path' => $path,
                'original_name' => basename($path),
                'mime_type' => $mime,
                'file_size' => $size,
                'status' => DiseaseDetectionStatus::Completed,
                'predicted_label' => $label,
                'confidence' => $confidence,
                'probabilities' => [
                    'healthy' => $label === 'healthy' ? $confidence : 12.4,
                    'cocci' => $label === 'cocci' ? $confidence : 4.1,
                    'ncd' => 2.2,
                    'salmo' => 1.8,
                ],
                'model_version' => 'demo-advisory',
                'advisory_notes' => $notes,
                'disclaimer' => DiseaseDetection::DISCLAIMER,
                'created_at' => now()->subDays(2 + $i)->setTime(11, 30),
                'updated_at' => now()->subDays(2 + $i)->setTime(11, 30),
            ]);
        }
    }
}
