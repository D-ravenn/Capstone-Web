<?php

namespace App\Http\Requests\FarmObservation;

use App\Models\PoultryBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFarmObservationRequest extends FormRequest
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
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'observation' => ['required', 'string', 'max:2000'],
            'environmental_conditions' => ['required', 'string', 'max:500'],
            'observed_signs' => ['nullable', 'array'],
            'observed_signs.*' => ['string', 'max:100'],
            'temperature' => ['nullable', 'numeric', 'between:-10,60'],
            'humidity' => ['nullable', 'numeric', 'between:0,100'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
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

                $batch = PoultryBatch::find($this->integer('poultry_batch_id'));
                $user = $this->user();

                if (! $batch->isActive()) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'Observations can only be recorded for active batches.',
                    );
                }

                if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'You are not assigned to the poultry house for this batch.',
                    );
                }
            },
        ];
    }
}
