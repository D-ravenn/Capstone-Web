<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single entry point for all stock movements so current_stock always
 * matches the transaction history. Later modules (feed and medicine
 * records) deduct stock through this service as well.
 */
class InventoryStockService
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function stockIn(
        InventoryItem $item,
        float $quantity,
        User $user,
        ?string $remarks = null,
    ): InventoryTransaction {
        $quantity = $this->validateQuantity($quantity);

        return DB::transaction(function () use ($item, $quantity, $user, $remarks) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            $item->current_stock = round($item->current_stock + $quantity, 2);
            $item->recorded_stock = round($item->recorded_stock + $quantity, 2);
            $item->save();

            $transaction = $this->createTransaction(
                $item,
                InventoryTransactionType::StockIn,
                $quantity,
                $user,
                $remarks,
            );

            $this->notificationService->refreshInventoryStockAlerts($item->fresh());

            return $transaction;
        });
    }

    public function stockOut(
        InventoryItem $item,
        float $quantity,
        User $user,
        ?string $remarks = null,
    ): InventoryTransaction {
        $quantity = $this->validateQuantity($quantity);

        return DB::transaction(function () use ($item, $quantity, $user, $remarks) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            if (! $item->canDeduct($quantity)) {
                throw ValidationException::withMessages([
                    'quantity' => ["Insufficient stock. Only {$item->current_stock} {$item->unit} available."],
                ]);
            }

            $newStock = round($item->current_stock - $quantity, 2);

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => ["Insufficient stock. Only {$item->current_stock} {$item->unit} available."],
                ]);
            }

            $item->current_stock = $newStock;
            $item->save();

            $transaction = $this->createTransaction(
                $item,
                InventoryTransactionType::StockOut,
                $quantity,
                $user,
                $remarks,
            );

            $this->notificationService->notifyLowStock($item->fresh());

            return $transaction;
        });
    }

    /**
     * @throws ValidationException
     */
    private function validateQuantity(float $quantity): float
    {
        if (is_nan($quantity) || is_infinite($quantity)) {
            throw ValidationException::withMessages([
                'quantity' => ['The quantity must be a valid number.'],
            ]);
        }

        $quantity = round($quantity, 2);

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => ['The quantity must be greater than zero.'],
            ]);
        }

        return $quantity;
    }

    private function createTransaction(
        InventoryItem $item,
        InventoryTransactionType $type,
        float $quantity,
        User $user,
        ?string $remarks,
    ): InventoryTransaction {
        return $item->transactions()->create([
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $item->current_stock,
            'remarks' => $remarks,
            'recorded_by' => $user->id,
        ]);
    }
}
