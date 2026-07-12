<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class SaveDashboardLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'layout' => ['required', 'array', 'min:1'],
            'layout.*.id' => ['required', 'string'],
            'layout.*.collapsed' => ['sometimes', 'boolean'],
            'layout.*.minimized' => ['sometimes', 'boolean'],
        ];
    }
}
