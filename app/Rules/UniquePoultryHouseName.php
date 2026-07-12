<?php

namespace App\Rules;

use App\Models\PoultryHouse;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniquePoultryHouseName implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $exists = PoultryHouse::query()
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($value))])
            ->when($this->ignoreId, fn ($query) => $query->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($exists) {
            $fail('This poultry house name already exists.');
        }
    }
}
