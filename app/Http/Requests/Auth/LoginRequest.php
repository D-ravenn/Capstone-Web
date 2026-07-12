<?php

namespace App\Http\Requests\Auth;

use App\Services\LoginSecurityService;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...app(LoginSecurityService::class)->credentialRules(),
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
