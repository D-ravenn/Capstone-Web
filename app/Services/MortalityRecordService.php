<?php

namespace App\Services;

use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MortalityRecordService
{
    public function __construct(
        private readonly MortalityImageService $imageService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<\Illuminate\Http\UploadedFile>  $photoFiles
     */
    public function record(array $data, User $user, array $photoFiles = []): MortalityRecord
    {
        return DB::transaction(function () use ($data, $user, $photoFiles) {
            $batch = PoultryBatch::query()
                ->whereKey($data['poultry_batch_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($data['death_count'] > $batch->current_population) {
                throw ValidationException::withMessages([
                    'death_count' => [
                        "Death count cannot exceed the batch's current quantity ({$batch->current_population}).",
                    ],
                ]);
            }

            $record = MortalityRecord::create([
                'poultry_batch_id' => $data['poultry_batch_id'],
                'death_count' => $data['death_count'],
                'deaths_am' => $data['deaths_am'] ?? null,
                'deaths_pm' => $data['deaths_pm'] ?? null,
                'cause' => $data['cause'],
                'description' => $data['description'] ?? null,
                'record_date' => $data['record_date'],
                'recorded_by' => $user->id,
            ]);

            if ($photoFiles !== []) {
                $this->imageService->storeMany($record, $photoFiles, $user);
            }

            $batch->update([
                'current_population' => $batch->current_population - $data['death_count'],
            ]);

            return $record->fresh(['batch.house', 'recorder', 'images.uploader']);
        });
    }
}
