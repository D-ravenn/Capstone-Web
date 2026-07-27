<?php

namespace App\Services;

use App\Enums\InventoryCategory;
use App\Http\Resources\MortalityRecordResource;
use App\Models\FarmObservation;
use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\OfflineSyncLog;
use App\Models\PoultryBatch;
use App\Models\User;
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
        private readonly NotificationService $notifications,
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
                $results[] = match ($record['type']) {
                    'mortality' => $this->pushMortality($user, $record['payload']),
                    'mortality_photos' => $this->pushMortalityPhotos($user, $record['payload']),
                    'feed' => $this->pushFeed($user, $record['payload']),
                    'medicine' => $this->pushMedicine($user, $record['payload']),
                    'observation' => $this->pushObservation($user, $record['payload']),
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
            }
        }

        return compact('processed', 'results', 'errors');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushFeed(User $user, array $payload): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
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

        $record = $this->feedRecords->create($validated, $user);

        return [
            'type' => 'feed',
            'feed_record_id' => $record->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushMedicine(User $user, array $payload): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'dosage' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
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

        $record = $this->medicineRecords->create($validated, $user);

        return [
            'type' => 'medicine',
            'medicine_record_id' => $record->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushObservation(User $user, array $payload): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'observation' => ['required', 'string', 'max:2000'],
            'environmental_conditions' => ['required', 'string', 'max:500'],
            'temperature' => ['nullable', 'numeric', 'between:-10,60'],
            'humidity' => ['nullable', 'numeric', 'between:0,100'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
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

        $observation = FarmObservation::create([
            ...$validated,
            'recorded_by' => $user->id,
        ]);

        $this->notifications->notifyEnvironmentalObservation(
            $observation->load('batch.house'),
        );

        return [
            'type' => 'observation',
            'farm_observation_id' => $observation->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushMortality(User $user, array $payload): array
    {
        $validated = Validator::make($payload, [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'death_count' => ['required', 'integer', 'min:1'],
            'cause' => ['required', 'string', 'max:255'],
            'record_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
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

        $photoFiles = $this->decodePhotoUploads($validated['photos'] ?? []);

        $record = $this->mortalityRecords->record(
            [
                'poultry_batch_id' => $validated['poultry_batch_id'],
                'death_count' => $validated['death_count'],
                'cause' => $validated['cause'],
                'description' => $validated['description'] ?? null,
                'record_date' => $validated['record_date'],
            ],
            $user,
            $photoFiles,
        );

        return [
            'type' => 'mortality',
            'mortality_record_id' => $record->id,
            'record' => MortalityRecordResource::make($record)->resolve(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function pushMortalityPhotos(User $user, array $payload): array
    {
        $validated = Validator::make($payload, [
            'mortality_record_id' => ['required', 'integer', 'exists:mortality_records,id'],
            'photos' => ['required', 'array', 'min:1', 'max:'.MortalityImageService::MAX_IMAGES_PER_RECORD],
            'photos.*.filename' => ['required', 'string', 'max:255'],
            'photos.*.mime_type' => ['required', 'string', 'in:image/jpeg,image/jpg,image/png,image/webp'],
            'photos.*.data' => ['required', 'string'],
        ])->validate();

        $record = MortalityRecord::query()
            ->with('batch')
            ->findOrFail($validated['mortality_record_id']);

        if ($user->isFlockman() && (! $record->batch || ! $user->canAccessBatch($record->batch))) {
            throw ValidationException::withMessages([
                'mortality_record_id' => ['You are not assigned to the poultry house for this batch.'],
            ]);
        }

        $images = $this->mortalityImages->storeMany(
            $record,
            $this->decodePhotoUploads($validated['photos']),
            $user,
        );

        return [
            'type' => 'mortality_photos',
            'mortality_record_id' => $record->id,
            'photo_count' => $images->count(),
            'photos' => $images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $image->url(),
                'original_name' => $image->original_name,
            ])->values()->all(),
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
