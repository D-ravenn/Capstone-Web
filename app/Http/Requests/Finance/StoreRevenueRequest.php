<?php

namespace App\Http\Requests\Finance;

use App\Enums\RevenueCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRevenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() || $this->user()?->isSecretary();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(RevenueCategory::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'description' => ['nullable', 'string', 'max:500'],
            'buyer_name' => ['nullable', 'string', 'max:150'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'transaction_date' => ['required', 'date'],
            'poultry_batch_id' => ['nullable', 'exists:poultry_batches,id'],
        ];
    }
}
