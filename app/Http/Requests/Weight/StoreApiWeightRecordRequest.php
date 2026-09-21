<?php

namespace App\Http\Requests\Weight;

use App\Models\PoultryBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreApiWeightRecordRequest extends FormRequest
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
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'avg_weight_kg' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'birds_weighed' => ['nullable', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:500'],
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

                if ($batch === null) {
                    return;
                }

                if (! $batch->isGrowing()) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'Weight can only be recorded for growing batches.',
                    );
                }
            },
        ];
    }
}
