<?php

namespace App\Http\Requests\PoultryHouse;

use App\Enums\HouseStatus;
use App\Enums\UserRole;
use App\Rules\UniquePoultryHouseName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePoultryHouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('capacity')) {
            $this->merge([
                'capacity' => str_replace(',', '', (string) $this->input('capacity')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                new UniquePoultryHouseName($this->route('poultry_house')?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::enum(HouseStatus::class)],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'flockman_ids' => ['nullable', 'array'],
            'flockman_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q
                    ->where('role', UserRole::Flockman->value)
                    ->where('is_active', true)),
            ],
        ];
    }
}
