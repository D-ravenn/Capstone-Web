<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $checklist = $this->input('sanitation_checklist');

        if (! is_array($checklist)) {
            return;
        }

        $normalized = [];

        foreach ($checklist as $key => $value) {
            $normalized[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        $this->merge(['sanitation_checklist' => $normalized]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'visitor_name' => ['required', 'string', 'max:255'],
            'vehicle_info' => ['nullable', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
            'time_in' => ['required', 'date_format:H:i'],
            'sanitation_checklist' => ['required', 'array'],
            'sanitation_checklist.foot_bath_completed' => ['required', 'boolean'],
            'sanitation_checklist.hands_sanitized' => ['required', 'boolean'],
            'sanitation_checklist.protective_gear_worn' => ['required', 'boolean'],
            'sanitation_checklist.vehicle_disinfected' => ['required', 'boolean'],
            'signature' => ['required', 'string', 'max:700000'],
        ];
    }

    public function messages(): array
    {
        return [
            'signature.required' => 'Visitor signature is required. Ask the visitor to sign on the pad.',
        ];
    }
}
