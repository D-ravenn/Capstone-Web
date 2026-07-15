<?php

namespace Database\Seeders\Demo;

use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use Database\Seeders\Support\DemoImageFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoMortalityRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $context = new DemoContext();
        foreach (PoultryBatch::query()->where('batch_code', 'like', 'DEMO-%')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) continue;
            $end = Carbon::parse($batch->harvest_date ?? $context->now)->min($context->now);
            $dates = iterator_to_array($context->dates(Carbon::parse($batch->arrival_date)->addDays(2), $end, 3));
            $target = (int) round($batch->bird_count * (0.02 + (($index === 1 ? 2 : $index % 3) * 0.01)));
            $base = intdiv($target, max(1, count($dates)));
            $remainder = $target % max(1, count($dates));
            foreach ($dates as $n => $date) {
                $deaths = $base + ($n < $remainder ? 1 : 0);
                if ($deaths === 0) continue;
                $record = MortalityRecord::query()->create([
                    'poultry_batch_id' => $batch->id, 'record_date' => $date->toDateString(), 'death_count' => $deaths,
                    'deaths_am' => intdiv($deaths, 2), 'deaths_pm' => $deaths - intdiv($deaths, 2),
                    'cause' => ['Heat stress', 'Injury', 'Unknown observation'][$n % 3],
                    'description' => 'Demo mortality count from field rounds.', 'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(16, 20), 'updated_at' => $date->copy()->setTime(16, 20),
                ]);
                if ($date->gte($context->now->copy()->subDays(30)) && $n % 3 === 0) {
                    [$path, $mime, $size] = DemoImageFactory::storeMortalityImage($batch->batch_code, $date, 1);
                    MortalityImage::query()->create(['mortality_record_id' => $record->id, 'image_path' => $path, 'original_name' => basename($path),
                        'mime_type' => $mime, 'file_size' => $size, 'uploaded_by' => $staff->id]);
                }
            }
            $batch->update(['current_population' => max(0, $batch->bird_count - $target)]);
        }
    }
}
