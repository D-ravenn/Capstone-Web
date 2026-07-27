<?php

namespace App\Http\Controllers\Web;

use App\Enums\AuditAction;
use App\Enums\InventoryCategory;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\Inventory\StockMovementRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Models\FarmSetting;
use App\Models\InventoryItem;
use App\Services\AuditLogService;
use App\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class InventoryController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly InventoryStockService $stockService,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $items = InventoryItem::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->string('search')}%");
            })
            ->when($request->filled('category'),
                fn ($query) => $query->where('category', $request->string('category')))
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock())
            ->when($request->boolean('expiring'), fn ($query) => $query->expiringSoon(30))
            ->orderBy('name')
            ->paginate($this->perPage($request, 50))
            ->withQueryString();

        return view('web.inventory.index', [
            'items' => $items,
            'categories' => InventoryCategory::cases(),
            'categoryColors' => FarmSetting::inventoryCategoryColors(),
            'filters' => $request->only(['search', 'category', 'low_stock', 'expiring']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.inventory.create', [
            'categories' => InventoryCategory::cases(),
        ]);
    }

    public function store(StoreInventoryItemRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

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
        }

        return redirect()->route('web.inventory.show', $item)
            ->with('success', 'Inventory item created successfully.');
    }

    public function show(Request $request, InventoryItem $inventory): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.inventory.show', [
            'item' => $inventory,
            'recentTransactions' => $inventory->transactions()
                ->with('recorder')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    public function edit(Request $request, InventoryItem $inventory): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.inventory.edit', [
            'item' => $inventory,
            'categories' => InventoryCategory::cases(),
        ]);
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventory): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $inventory->update($request->validated());

        return redirect()->route('web.inventory.show', $inventory)
            ->with('success', 'Inventory item updated successfully.');
    }

    public function stockIn(StockMovementRequest $request, InventoryItem $inventory): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        try {
            $this->stockService->stockIn(
                $inventory,
                (float) $request->validated('quantity'),
                $request->user(),
                $request->validated('remarks'),
            );
            $this->auditLog->log(AuditAction::StockAdjustment, $request->user(), $inventory, [
                'direction' => 'in',
                'quantity' => (float) $request->validated('quantity'),
            ], $request);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock added successfully.');
    }

    public function stockOut(StockMovementRequest $request, InventoryItem $inventory): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        try {
            $this->stockService->stockOut(
                $inventory,
                (float) $request->validated('quantity'),
                $request->user(),
                $request->validated('remarks'),
            );
            $this->auditLog->log(AuditAction::StockAdjustment, $request->user(), $inventory, [
                'direction' => 'out',
                'quantity' => (float) $request->validated('quantity'),
            ], $request);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock deducted successfully.');
    }

    public function transactions(Request $request, InventoryItem $inventory): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $transactions = $inventory->transactions()
            ->with('recorder')
            ->orderBy('created_at', $direction)
            ->orderBy('id', $direction)
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        return view('web.inventory.transactions', [
            'item' => $inventory,
            'transactions' => $transactions,
            'direction' => $direction,
        ]);
    }
}
