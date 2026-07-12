<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'entry_type',
    'category',
    'amount',
    'description',
    'buyer_name',
    'quantity',
    'unit_price',
    'transaction_date',
    'poultry_batch_id',
    'recorded_by',
])]
class FinancialTransaction extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => FinancialEntryType::class,
            'amount' => 'float',
            'quantity' => 'float',
            'unit_price' => 'float',
            'transaction_date' => 'date',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoultryBatch::class, 'poultry_batch_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function categoryLabel(): string
    {
        if ($this->entry_type === FinancialEntryType::Revenue) {
            return RevenueCategory::tryFrom($this->category)?->label() ?? ucfirst(str_replace('_', ' ', $this->category));
        }

        return ExpenseCategory::tryFrom($this->category)?->label() ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function scopeRevenue(Builder $query): Builder
    {
        return $query->where('entry_type', FinancialEntryType::Revenue);
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('entry_type', FinancialEntryType::Expense);
    }

    public function scopeInPeriod(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('transaction_date', '<=', $to));
    }
}
