<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockMovementRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Http\Resources\InventoryItemResource;
use App\Http\Resources\InventoryTransactionResource;
use App\Models\InventoryItem;
use App\Services\InventoryStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InventoryItemController extends Controller
{
    public function __construct(
        private readonly InventoryStockService $stockService,
    ) {}

    /**
     * List items with search, category, and low-stock filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sortColumn = match ($request->string('sort')->toString()) {
            'stock' => 'current_stock',
            'category' => 'category',
            'name' => 'name',
            default => 'name',
        };

        $sortDirection = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        $items = InventoryItem::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->string('search')}%");
            })
            ->when($request->filled('category'),
                fn ($query) => $query->where('category', $request->string('category')))
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock())
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($this->perPage($request, 15));

        return InventoryItemResource::collection($items);
    }

    public function store(StoreInventoryItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $initialStock = (float) ($validated['initial_stock'] ?? 0);
        unset($validated['initial_stock']);

        $item = InventoryItem::create($validated);

        if ($initialStock > 0) {
            $this->stockService->stockIn(
                $item,
                $initialStock,
                $request->user(),
                'Opening stock',
            );
            $item->refresh();
        }

        return response()->json([
            'message' => 'Inventory item created successfully.',
            'item' => new InventoryItemResource($item),
        ], 201);
    }

    public function show(InventoryItem $inventoryItem): JsonResponse
    {
        return response()->json(['item' => new InventoryItemResource($inventoryItem)]);
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventoryItem): JsonResponse
    {
        $inventoryItem->update($request->validated());

        return response()->json([
            'message' => 'Inventory item updated successfully.',
            'item' => new InventoryItemResource($inventoryItem),
        ]);
    }

    public function stockIn(StockMovementRequest $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->stockService->stockIn(
            $inventoryItem,
            (float) $request->validated('quantity'),
            $request->user(),
            $request->validated('remarks'),
        );

        return response()->json([
            'message' => 'Stock added successfully.',
            'item' => new InventoryItemResource($inventoryItem->fresh()),
        ]);
    }

    public function stockOut(StockMovementRequest $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->stockService->stockOut(
            $inventoryItem,
            (float) $request->validated('quantity'),
            $request->user(),
            $request->validated('remarks'),
        );

        return response()->json([
            'message' => 'Stock deducted successfully.',
            'item' => new InventoryItemResource($inventoryItem->fresh()),
        ]);
    }

    /**
     * Feed-category items only, readable by every role so flockmen can
     * pick a feed type when recording consumption.
     */
    public function feedItems(): AnonymousResourceCollection
    {
        $items = InventoryItem::query()
            ->where('category', \App\Enums\InventoryCategory::Feed)
            ->orderBy('name')
            ->get();

        return InventoryItemResource::collection($items);
    }

    /**
     * Medicine-category items only, readable by every role so flockmen
     * can pick a medicine when recording administration.
     */
    public function medicineItems(): AnonymousResourceCollection
    {
        $items = InventoryItem::query()
            ->where('category', \App\Enums\InventoryCategory::Medicine)
            ->orderBy('name')
            ->get();

        return InventoryItemResource::collection($items);
    }

    /**
     * Movement history for one item (inventory history).
     */
    public function transactions(Request $request, InventoryItem $inventoryItem): AnonymousResourceCollection
    {
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $transactions = $inventoryItem->transactions()
            ->with('recorder')
            ->orderBy('created_at', $direction)
            ->orderBy('id', $direction)
            ->paginate($this->perPage($request, 15));

        return InventoryTransactionResource::collection($transactions);
    }
}
