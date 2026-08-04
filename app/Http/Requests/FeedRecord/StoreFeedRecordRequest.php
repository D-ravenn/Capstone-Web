<?php

namespace App\Http\Requests\FeedRecord;

use App\Enums\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFeedRecordRequest extends FormRequest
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
        return [
            'poultry_batch_id' => ['required', 'integer', 'exists:poultry_batches,id'],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'client_uuid' => ['nullable', 'string', 'max:100'],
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

                $batch = PoultryBatch::find($this->integer('poultry_batch_id'));
                $item = InventoryItem::find($this->integer('inventory_item_id'));
                $user = $this->user();

                if (! $batch->isActive()) {
                    $validator->errors()->add('poultry_batch_id', 'Feed can only be recorded for active batches.');
                }

                // Flockmen may only record for houses they are assigned to.
                if ($user->isFlockman() && ! $user->canAccessBatch($batch)) {
                    $validator->errors()->add(
                        'poultry_batch_id',
                        'You are not assigned to the poultry house for this batch.',
                    );
                }

                if ($item->category !== InventoryCategory::Feed) {
                    $validator->errors()->add('inventory_item_id', 'The selected item is not a feed.');
                }
            },
        ];
    }
}
