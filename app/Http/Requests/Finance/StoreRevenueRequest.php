<?php

namespace App\Http\Requests\Finance;

use App\Enums\RevenueCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRevenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || $user->isFlockman()) {
            return false;
        }

        if ($user->isManager()) {
            return true;
        }

        if ($user->isSecretary()) {
            $category = $this->input('category');

            return in_array($category, array_map(
                fn (RevenueCategory $case) => $case->value,
                RevenueCategory::secretaryRecordable(),
            ), true);
        }

        return false;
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

                $user = $this->user();
                $category = RevenueCategory::tryFrom((string) $this->input('category'));

                if ($user?->isSecretary() && $category && ! in_array($category, RevenueCategory::secretaryRecordable(), true)) {
                    $validator->errors()->add('category', 'Only manure, sako, or other income revenue can be recorded by the secretary.');
                }

                if ($user?->isSecretary() && $category === RevenueCategory::VitarichSales) {
                    $validator->errors()->add('category', 'Vitarich settlement revenue is manager-only.');
                }
            },
        ];
    }
}
