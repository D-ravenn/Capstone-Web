<?php

namespace App\Http\Requests\MortalityRecord;

use App\Models\MortalityRecord;
use App\Services\MortalityImageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMortalityPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Preserve mobile compatibility: normalize legacy `images` into `photos`.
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
        $this->convertedFiles = null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $photoRules = ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'];

        return [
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
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var MortalityRecord|null $record */
                $record = $this->route('mortality') ?? $this->route('mortality_record');
                if (! $record instanceof MortalityRecord) {
                    return;
                }

                $incoming = count($this->photoFiles());
                $existing = $record->images()->count();
                if ($existing + $incoming > MortalityImageService::MAX_IMAGES_PER_RECORD) {
                    $remaining = max(0, MortalityImageService::MAX_IMAGES_PER_RECORD - $existing);
                    $validator->errors()->add(
                        'photos',
                        "This record already has {$existing} photo(s). You can add at most {$remaining} more.",
                    );
                }
            },
        ];
    }
}
