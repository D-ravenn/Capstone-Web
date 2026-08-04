<?php

namespace App\Services;

use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Support\ClientUuidIdempotency;
use App\Support\IdempotentResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MortalityRecordService
{
    /** @var list<string> */
    private const FINGERPRINT_KEYS = [
        'poultry_batch_id',
        'death_count',
        'deaths_am',
        'deaths_pm',
        'cause',
        'description',
        'record_date',
    ];

    public function __construct(
        private readonly MortalityImageService $imageService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<\Illuminate\Http\UploadedFile>  $photoFiles
     * @return IdempotentResult<MortalityRecord>
     */
    public function record(array $data, User $user, array $photoFiles = []): IdempotentResult
    {
        $clientUuid = ClientUuidIdempotency::normalizeUuid($data['client_uuid'] ?? null);
        unset($data['client_uuid']);

        if ($clientUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(MortalityRecord::class, $user->id, $clientUuid);
            if ($existing instanceof MortalityRecord) {
                $this->assertFingerprint($clientUuid, $data, $existing);

                return new IdempotentResult(
                    $existing->fresh(['batch.house', 'recorder', 'images.uploader']),
                    true,
                );
            }
        }

        try {
            $record = DB::transaction(function () use ($data, $user, $photoFiles, $clientUuid) {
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
                    'client_uuid' => $clientUuid,
                ]);

                if ($photoFiles !== []) {
                    $this->imageService->storeMany($record, $photoFiles, $user);
                }

                $batch->update([
                    'current_population' => $batch->current_population - $data['death_count'],
                ]);

                return $record->fresh(['batch.house', 'recorder', 'images.uploader']);
            });
        } catch (QueryException $exception) {
            if ($clientUuid === null || ! ClientUuidIdempotency::isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = ClientUuidIdempotency::findOwned(MortalityRecord::class, $user->id, $clientUuid);
            if (! $existing instanceof MortalityRecord) {
                throw $exception;
            }

            $this->assertFingerprint($clientUuid, $data, $existing);

            return new IdempotentResult(
                $existing->fresh(['batch.house', 'recorder', 'images.uploader']),
                true,
            );
        }

        return new IdempotentResult($record, false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertFingerprint(string $clientUuid, array $data, MortalityRecord $existing): void
    {
        ClientUuidIdempotency::assertPayloadMatches(
            $clientUuid,
            $data,
            [
                'poultry_batch_id' => $existing->poultry_batch_id,
                'death_count' => $existing->death_count,
                'deaths_am' => $existing->deaths_am,
                'deaths_pm' => $existing->deaths_pm,
                'cause' => $existing->cause,
                'description' => $existing->description,
                'record_date' => $existing->record_date,
            ],
            self::FINGERPRINT_KEYS,
        );
    }
}
