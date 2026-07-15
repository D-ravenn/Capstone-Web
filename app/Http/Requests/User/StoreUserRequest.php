<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
        $allowedRoles = UserRole::values();

        // Secretaries are not allowed to register another manager.
        if ($this->user()?->isSecretary()) {
            $allowedRoles = [
                UserRole::Secretary->value,
                UserRole::Flockman->value,
            ];
        }

        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'phone' => [
                'nullable',
                'regex:/^[0-9+\-\s()]+$/',
                'max:20',
            ],

            'role' => [
                'required',
                Rule::in($allowedRoles),
            ],

            'password' => [
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],

            'poultry_house_id' => [
                Rule::requiredIf(fn () => $this->input('role') === UserRole::Flockman->value),
                'nullable',
                'integer',
                Rule::exists('poultry_houses', 'id')->whereNull('archived_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'poultry_house_id.required' => 'Select a poultry house for this flockman.',
        ];
    }
}