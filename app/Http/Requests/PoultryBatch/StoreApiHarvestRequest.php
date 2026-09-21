<?php

namespace App\Http\Requests\PoultryBatch;

use Illuminate\Foundation\Http\FormRequest;

class StoreApiHarvestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'harvest_date' => ['required', 'date'],
            'birds_harvested' => ['required', 'integer', 'min:1'],
            'avg_harvest_weight_kg' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'harvest_buyer' => ['nullable', 'string', 'max:120'],
        ];
    }
}
