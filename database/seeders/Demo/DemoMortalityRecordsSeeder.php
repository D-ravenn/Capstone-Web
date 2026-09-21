<?php

namespace Database\Seeders\Demo;

use App\Enums\BatchStatus;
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
        foreach (PoultryBatch::query()->where('status', BatchStatus::Growing)->orderBy('batch_code')->get() as $index => $batch) {
            $staff = $batch->flockmen()->first();
            if (! $staff) {
                continue;
            }
            $arrival = Carbon::parse($batch->arrival_date);
            $total = 0;
            $spikeDate = $context->now->copy()->subDays($index === 1 ? 4 : 99);
            foreach ($context->dates($arrival->copy()->addDay(), $context->now->copy()->subDay(), 1) as $n => $date) {
                $age = $arrival->diffInDays($date);
                $deaths = $age <= 7 ? 3 + (($n + $index) % 2) : 1 + (($n + $index) % 3);
                if ($date->isSameDay($spikeDate)) {
                    $deaths = 8;
                }
                $total += $deaths;
                $record = MortalityRecord::query()->create([
                    'poultry_batch_id' => $batch->id,
                    'record_date' => $date->toDateString(),
                    'death_count' => $deaths,
                    'deaths_am' => intdiv($deaths, 2),
                    'deaths_pm' => $deaths - intdiv($deaths, 2),
                    'cause' => $deaths >= 8 ? 'Heat stress' : ['Unknown observation', 'Injury', 'Weak chick'][$n % 3],
                    'description' => $deaths >= 8
                        ? 'Higher count after a hot afternoon; ventilation checked.'
                        : 'Daily mortality from morning and afternoon rounds.',
                    'recorded_by' => $staff->id,
                    'created_at' => $date->copy()->setTime(16, 10),
                    'updated_at' => $date->copy()->setTime(16, 10),
                ]);
                if ($date->gte($context->now->copy()->subDays(10)) && $n % 5 === 0) {
                    [$path, $mime, $size] = DemoImageFactory::storeMortalityImage($batch->batch_code, $date, 1);
                    MortalityImage::query()->create([
                        'mortality_record_id' => $record->id,
                        'image_path' => $path,
                        'original_name' => basename($path),
                        'mime_type' => $mime,
                        'file_size' => $size,
                        'uploaded_by' => $staff->id,
                    ]);
                }
            }
            $batch->update(['current_population' => max(0, $batch->bird_count - $total)]);
        }
    }
}
