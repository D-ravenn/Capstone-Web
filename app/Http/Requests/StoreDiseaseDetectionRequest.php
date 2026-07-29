<?php

namespace App\Http\Requests;

use App\Models\PoultryBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDiseaseDetectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'poultry_house_id' => ['nullable', 'integer', 'exists:poultry_houses,id'],
            'poultry_batch_id' => ['nullable', 'integer', 'exists:poultry_batches,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Please upload a photo for health screening.',
            'image.mimes' => 'Only JPG, JPEG, PNG, and WebP images are allowed.',
            'image.max' => 'The image must be 2 MB or smaller.',
        ];
    }

    /**
     * @return array{poultry_house_id: ?int, poultry_batch_id: ?int}
     */
    public function context(): array
    {
        return [
            'poultry_house_id' => $this->filled('poultry_house_id') ? $this->integer('poultry_house_id') : null,
            'poultry_batch_id' => $this->filled('poultry_batch_id') ? $this->integer('poultry_batch_id') : null,
        ];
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

                $batchId = $this->filled('poultry_batch_id') ? $this->integer('poultry_batch_id') : null;
                if ($batchId === null) {
                    return;
                }

                $batch = PoultryBatch::find($batchId);
                $user = $this->user();

                if ($batch === null) {
                    return;
                }

                if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'You are not assigned to this batch.',
                    );
                }

                if ($this->filled('poultry_house_id')
                    && (int) $batch->poultry_house_id !== $this->integer('poultry_house_id')) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'The selected batch does not belong to the selected house.',
                    );
                }
            },
        ];
    }
}
