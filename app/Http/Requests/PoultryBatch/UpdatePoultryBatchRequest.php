<?php

namespace App\Http\Requests\PoultryBatch;

use App\Enums\UserRole;
use App\Models\PoultryBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePoultryBatchRequest extends FormRequest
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
            'poultry_house_id' => [
                'required',
                'exists:poultry_houses,id',
            ],
            'breed' => [
                'required',
                'string',
                'max:255',
            ],
            'supplier' => [
                'nullable',
                'string',
                'max:255',
            ],
            'arrival_date' => [
                'required',
                'date',
            ],
            'expected_harvest_date' => [
                'nullable',
                'date',
                'after_or_equal:arrival_date',
            ],
            'bird_count' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'flockman_ids' => [
                'nullable',
                'array',
            ],
            'flockman_ids.*' => [
                'distinct',
                Rule::exists('users', 'id')
                    ->where(fn ($query) => $query->where('role', UserRole::Flockman->value)),
            ],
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

                /** @var PoultryBatch|null $batch */
                $batch = $this->route('poultry_batch');

                if (! $batch) {
                    return;
                }

                $requestedCount = $this->integer('bird_count');

                if ($requestedCount !== $batch->bird_count
                    && $batch->current_population !== $batch->bird_count) {
                    $validator->errors()->add(
                        'bird_count',
                        'Bird count cannot be changed after monitoring has started.',
                    );
                }
            },
        ];
    }
}
