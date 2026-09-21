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
                $houseId = $this->filled('poultry_house_id') ? $this->integer('poultry_house_id') : null;
                $user = $this->user();

                if ($batchId !== null) {
                    $batch = PoultryBatch::find($batchId);

                    if ($batch === null) {
                        return;
                    }

                    if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
                        $validator->errors()->add(
                            'poultry_batch_id',
                            'You are not assigned to this batch.',
                        );
                    }

                    if ($houseId !== null
                        && (int) $batch->poultry_house_id !== $houseId) {
                        $validator->errors()->add(
                            'poultry_batch_id',
                            'The selected batch does not belong to the selected house.',
                        );
                    }
                } elseif ($houseId !== null && $user->isFlockman()) {
                    if (! $user->assignedHouses()->whereKey($houseId)->exists()) {
                        $validator->errors()->add(
                            'poultry_house_id',
                            'You are not assigned to this poultry house.',
                        );
                    }
                }
            },
        ];
    }
}
