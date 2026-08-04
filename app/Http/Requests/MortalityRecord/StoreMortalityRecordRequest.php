<?php

namespace App\Http\Requests\MortalityRecord;

use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Services\MortalityImageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMortalityRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mobile clients historically upload multipart files as `images[]`.
     * Normalize that alias into the canonical `photos` field before validation.
     */
    protected function prepareForValidation(): void
    {
        $photos = $this->files->get('photos');
        if (! empty($photos)) {
            return;
        }

        $images = $this->files->get('images');
        if (empty($images)) {
            return;
        }

        $this->files->set('photos', $images);
        // Request::allFiles() caches converted uploads; clear so validation sees photos.
        $this->convertedFiles = null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $photoRules = ['file', 'mimes:jpeg,jpg,png,webp', 'max:2048'];

        return [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'death_count' => ['nullable', 'integer', 'min:1'],
            'deaths_am' => ['nullable', 'integer', 'min:0'],
            'deaths_pm' => ['nullable', 'integer', 'min:0'],
            'cause' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
            'photos' => ['required', 'array', 'min:1', 'max:'.MortalityImageService::MAX_IMAGES_PER_RECORD],
            'photos.*' => $photoRules,
            'images' => ['nullable', 'array', 'max:'.MortalityImageService::MAX_IMAGES_PER_RECORD],
            'images.*' => $photoRules,
        ];
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    public function photoFiles(): array
    {
        return array_values(array_filter(
            $this->file('photos', []) ?: [],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);
        $am = isset($data['deaths_am']) ? (int) $data['deaths_am'] : null;
        $pm = isset($data['deaths_pm']) ? (int) $data['deaths_pm'] : null;

        if ($am !== null || $pm !== null) {
            $data['deaths_am'] = $am ?? 0;
            $data['deaths_pm'] = $pm ?? 0;
            $data['death_count'] = $data['deaths_am'] + $data['deaths_pm'];
        }

        if (empty($data['death_count'])) {
            $data['death_count'] = (int) ($this->input('death_count') ?? 0);
        }

        return $data;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $photos = $this->photoFiles();
                if ($photos === []) {
                    $validator->errors()->add(
                        'photos',
                        'At least one photo is required to verify mortality records.',
                    );

                    return;
                }

                if (count($photos) > MortalityImageService::MAX_IMAGES_PER_RECORD) {
                    $validator->errors()->add(
                        'photos',
                        'You may upload at most '.MortalityImageService::MAX_IMAGES_PER_RECORD.' photos per mortality record.',
                    );

                    return;
                }

                $batch = PoultryBatch::find($this->integer('poultry_batch_id'));
                $user = $this->user();

                if (! $batch->isActive()) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'Mortality can only be recorded for active batches.',
                    );
                }

                if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'You are not assigned to the poultry house for this batch.',
                    );
                }

                $deathCount = $this->filled('death_count') ? $this->integer('death_count') : 0;
                if ($this->filled('deaths_am') || $this->filled('deaths_pm')) {
                    $deathCount = $this->integer('deaths_am') + $this->integer('deaths_pm');
                }

                if ($deathCount < 1) {
                    $validator->errors()->add(
                        'death_count',
                        'Enter total deaths or AM/PM counts like the daily logbook.',
                    );

                    return;
                }

                if ($deathCount > $batch->current_population) {
                    $validator->errors()->add(
                        'death_count',
                        "Death count cannot exceed the batch's current quantity ({$batch->current_population}).",
                    );
                }
            },
        ];
    }
}
