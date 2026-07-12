<?php

namespace App\Http\Requests\Inventory;

use App\Enums\InventoryCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Stock is intentionally NOT editable here; it only changes through
     * stock-in/stock-out transactions to keep the audit trail intact.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('inventory_items', 'name')->ignore(
                    $this->route('inventory_item') ?? $this->route('inventory')
                ),
            ],
            'category' => ['required', Rule::enum(InventoryCategory::class)],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'critical_level' => ['nullable', 'numeric', 'min:0'],
            'expires_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
