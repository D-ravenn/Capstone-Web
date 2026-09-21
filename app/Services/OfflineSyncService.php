<?php

namespace App\Services;

use App\Enums\InventoryCategory;
use App\Exceptions\IdempotencyConflictException;
use App\Http\Resources\MortalityRecordResource;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\OfflineSyncLog;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Support\ClientUuidIdempotency;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OfflineSyncService
{
    public function __construct(
        private readonly MortalityRecordService $mortalityRecords,
        private readonly MortalityImageService $mortalityImages,
        private readonly FeedRecordService $feedRecords,
        private readonly MedicineRecordService $medicineRecords,
        private readonly FarmObservationService $farmObservations,
        private readonly WeightRecordService $weightRecords,
    ) {}

    /**
     * @param  list<array{type: string, payload: array<string, mixed>, client_uuid?: string}>  $records
     * @return array{processed: int, results: list<array<string, mixed>>, errors: list<array<string, mixed>>}
     */
    public function pushRecords(User $user, array $records): array
    {
        $processed = 0;
        $results = [];
        $errors = [];

        foreach ($records as $index => $record) {
            try {
                $clientUuid = ClientUuidIdempotency::normalizeUuid(
                    $record['client_uuid'] ?? $record['payload']['client_uuid'] ?? null,
                );

                $results[] = match ($record['type']) {
                    'mortality' => $this->pushMortality($user, $record['payload'], $clientUuid),
                    'mortality_photos' => throw ValidationException::withMessages([
                        'type' => [
                            'The mortality_photos sync type is deprecated. Include photos with the mortality record push.',
                        ],
                    ]),
                    'feed' => $this->pushFeed($user, $record['payload'], $clientUuid),
                    'medicine' => $this->pushMedicine($user, $record['payload'], $clientUuid),
                    'observation' => $this->pushObservation($user, $record['payload'], $clientUuid),
                    'weight' => $this->pushWeight($user, $record['payload'], $clientUuid),
                    default => throw ValidationException::withMessages([
                        "records.{$index}.type" => ['Unsupported sync record type for durable write.'],
                    ]),
                };
                $processed++;
            } catch (ValidationException $e) {
                $errors[] = [
                    'index' => $index,
                    'type' => $record['type'],
                    'messages' => $e->errors(),
                ];
            } catch (IdempotencyConflictException $e) {
                $errors[] = [
                    'index' => $index,
                    'type' => $record['type'],
                    'messages' => [
                        'client_uuid' => [$e->getMessage()],
                    ],
                ];
            }
        }

        return compact('processed', 'results', 'errors');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushFeed(User $user, array $payload, ?string $clientUuid): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);
        $item = InventoryItem::query()->findOrFail($validated['inventory_item_id']);

        if (! $batch->isActive()) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['Feed can only be recorded for active batches.'],
            ]);
        }

        if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['You are not assigned to the poultry house for this batch.'],
            ]);
        }

        if ($item->category !== InventoryCategory::Feed) {
            throw ValidationException::withMessages([
                'inventory_item_id' => ['The selected item is not a feed.'],
            ]);
        }

        $validated['client_uuid'] = $clientUuid ?? ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        $result = $this->feedRecords->create($validated, $user);

        return [
            'type' => 'feed',
            'feed_record_id' => $result->record->id,
            'client_uuid' => $result->record->client_uuid,
            'replayed' => $result->replayed,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushMedicine(User $user, array $payload, ?string $clientUuid): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'dosage' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);
        $item = InventoryItem::query()->findOrFail($validated['inventory_item_id']);

        if (! $batch->isActive()) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['Medicine can only be recorded for active batches.'],
            ]);
        }

        if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['You are not assigned to the poultry house for this batch.'],
            ]);
        }

        if ($item->category !== InventoryCategory::Medicine) {
            throw ValidationException::withMessages([
                'inventory_item_id' => ['The selected item is not a medicine.'],
            ]);
        }

        $validated['client_uuid'] = $clientUuid ?? ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        $result = $this->medicineRecords->create($validated, $user);

        return [
            'type' => 'medicine',
            'medicine_record_id' => $result->record->id,
            'client_uuid' => $result->record->client_uuid,
            'replayed' => $result->replayed,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushObservation(User $user, array $payload, ?string $clientUuid): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'observation' => ['required', 'string', 'max:2000'],
            'environmental_conditions' => ['required', 'string', 'max:500'],
            'temperature' => ['nullable', 'numeric', 'between:-10,60'],
            'humidity' => ['nullable', 'numeric', 'between:0,100'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);

        if (! $batch->isActive()) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['Observations can only be recorded for active batches.'],
            ]);
        }

        if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['You are not assigned to the poultry house for this batch.'],
            ]);
        }

        $validated['client_uuid'] = $clientUuid ?? ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        $result = $this->farmObservations->create($validated, $user);

        return [
            'type' => 'observation',
            'farm_observation_id' => $result->record->id,
            'client_uuid' => $result->record->client_uuid,
            'replayed' => $result->replayed,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushWeight(User $user, array $payload, ?string $clientUuid): array
    {
        if ($user->isFlockman()) {
            throw ValidationException::withMessages([
                'type' => ['Weight records can only be synced by managers and secretaries.'],
            ]);
        }

        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'avg_weight_kg' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'birds_weighed' => ['nullable', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);

        if (! $batch->isGrowing()) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['Weight can only be recorded for growing batches.'],
            ]);
        }

        $validated['client_uuid'] = $clientUuid ?? ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        $result = $this->weightRecords->create($validated, $user);

        return [
            'type' => 'weight',
            'weight_record_id' => $result->record->id,
            'client_uuid' => $result->record->client_uuid,
            'replayed' => $result->replayed,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushMortality(User $user, array $payload, ?string $clientUuid): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'death_count' => ['required', 'integer', 'min:1'],
            'cause' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
            'photos' => ['required', 'array', 'min:1', 'max:'.MortalityImageService::MAX_IMAGES_PER_RECORD],
            'photos.*.filename' => ['required_with:photos', 'string', 'max:255'],
            'photos.*.mime_type' => ['required_with:photos', 'string', 'in:image/jpeg,image/jpg,image/png,image/webp'],
            'photos.*.data' => ['required_with:photos', 'string'],
        ])->validate();

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);

        if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['You are not assigned to the poultry house for this batch.'],
            ]);
        }

        $resolvedUuid = $clientUuid ?? ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);

        // Identical replay: skip photo decode/re-upload and population side effects.
        if ($resolvedUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(MortalityRecord::class, $user->id, $resolvedUuid);
            if ($existing instanceof MortalityRecord) {
                $result = $this->mortalityRecords->record(
                    [
                        'poultry_batch_id' => $validated['poultry_batch_id'],
                        'death_count' => $validated['death_count'],
                        'cause' => $validated['cause'],
                        'description' => $validated['description'] ?? null,
                        'record_date' => $validated['record_date'],
                        'client_uuid' => $resolvedUuid,
                    ],
                    $user,
                    [],
                );

                return [
                    'type' => 'mortality',
                    'mortality_record_id' => $result->record->id,
                    'client_uuid' => $result->record->client_uuid,
                    'replayed' => $result->replayed,
                    'record' => MortalityRecordResource::make($result->record)->resolve(),
                ];
            }
        }

        $photoFiles = $this->decodePhotoUploads($validated['photos'] ?? []);

        $result = $this->mortalityRecords->record(
            [
                'poultry_batch_id' => $validated['poultry_batch_id'],
                'death_count' => $validated['death_count'],
                'cause' => $validated['cause'],
                'description' => $validated['description'] ?? null,
                'record_date' => $validated['record_date'],
                'client_uuid' => $resolvedUuid,
            ],
            $user,
            $photoFiles,
        );

        return [
            'type' => 'mortality',
            'mortality_record_id' => $result->record->id,
            'client_uuid' => $result->record->client_uuid,
            'replayed' => $result->replayed,
            'record' => MortalityRecordResource::make($result->record)->resolve(),
        ];
    }

    /**
     * @param  list<array{filename: string, mime_type: string, data: string}>  $photos
     * @return list<UploadedFile>
     */
    private function decodePhotoUploads(array $photos): array
    {
        $files = [];

        foreach ($photos as $photo) {
            $binary = base64_decode((string) $photo['data'], true);
            if ($binary === false || $binary === '') {
                throw ValidationException::withMessages([
                    'photos' => ['One or more synced photos could not be decoded.'],
                ]);
            }

            if (strlen($binary) > MortalityImageService::MAX_UPLOAD_BYTES) {
                throw ValidationException::withMessages([
                    'photos' => ['Each synced photo must be 2 MB or smaller.'],
                ]);
            }

            $extension = match ($photo['mime_type']) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

            $tempPath = tempnam(sys_get_temp_dir(), 'sync_photo_');
            if ($tempPath === false) {
                throw ValidationException::withMessages([
                    'photos' => ['Failed to prepare synced photo upload.'],
                ]);
            }

            $target = $tempPath.'.'.$extension;
            rename($tempPath, $target);
            file_put_contents($target, $binary);

            $files[] = new UploadedFile(
                $target,
                basename((string) $photo['filename']) ?: 'sync_'.Str::uuid().'.'.$extension,
                (string) $photo['mime_type'],
                null,
                true,
            );
        }

        return $files;
    }

    public function logPush(User $user, ?string $deviceId, int $recordsCount, array $summary): void
    {
        OfflineSyncLog::create([
            'user_id' => $user->id,
            'device_id' => $deviceId,
            'direction' => 'push',
            'records_count' => $recordsCount,
            'payload_summary' => $summary,
            'synced_at' => now(),
        ]);
    }
}
