<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\RevenueCategory;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\EnforcesFinancialAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\Finance\StoreExpenseRequest;
use App\Http\Requests\Finance\StoreRevenueRequest;
use App\Models\FinancialTransaction;
use App\Models\PoultryBatch;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    use BlocksFlockmanAccess;
    use EnforcesFinancialAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly FinanceService $financeService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if ($redirect = $this->blockConfidentialFinance($request)) {
            return $redirect;
        }

        $from = $request->string('date_from')->toString() ?: now()->subMonths(4)->startOfMonth()->toDateString();
        $to = $request->string('date_to')->toString() ?: now()->endOfMonth()->toDateString();

        $transactions = FinancialTransaction::query()
            ->with(['batch', 'recorder'])
            ->inPeriod($from, $to)
            ->when($request->filled('entry_type'), fn ($q) => $q->where('entry_type', $request->string('entry_type')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($this->perPage($request, 25))
            ->withQueryString();

        return view('web.finance.index', [
            'transactions' => $transactions,
            'summary' => $this->financeService->summary($from, $to),
            'monthlyTrends' => $this->financeService->monthlyTrends(5),
            'revenueBreakdown' => $this->financeService->revenueBreakdown($from, $to),
            'expenseBreakdown' => $this->financeService->expenseBreakdown($from, $to),
            'revenueCategories' => RevenueCategory::cases(),
            'expenseCategories' => ExpenseCategory::cases(),
            'filters' => $request->only(['date_from', 'date_to', 'entry_type', 'category']),
        ]);
    }

    public function createRevenue(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $user = $request->user();
        if (! $user?->canRecordOperationalRevenue()) {
            return redirect()->route('dashboard')->with('error', 'You are not allowed to record revenue.');
        }

        $categories = $user->canRecordVitarichSettlement()
            ? RevenueCategory::cases()
            : RevenueCategory::secretaryRecordable();

        return view('web.finance.create-revenue', [
            'categories' => $categories,
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->limit(50)->get(),
            'manureDefaultUnitPrice' => \App\Models\FarmSetting::manureDefaultUnitPrice(),
            'cancelRoute' => $user->canViewConfidentialFinance() ? 'web.finance.index' : 'dashboard',
        ]);
    }

    public function storeRevenue(StoreRevenueRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $this->financeService->record([
            ...$request->validated(),
            'entry_type' => FinancialEntryType::Revenue->value,
            'recorded_by' => $request->user()->id,
        ]);

        $redirectRoute = $request->user()->canViewConfidentialFinance()
            ? 'web.finance.index'
            : 'dashboard';

        return redirect()->route($redirectRoute)
            ->with('success', 'Revenue entry recorded.');
    }

    public function createExpense(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()?->canRecordExpenses()) {
            return redirect()->route('dashboard')->with('error', 'You are not allowed to record expenses.');
        }

        return view('web.finance.create-expense', [
            'categories' => ExpenseCategory::cases(),
            'cancelRoute' => $request->user()->canViewConfidentialFinance() ? 'web.finance.index' : 'dashboard',
        ]);
    }

    public function storeExpense(StoreExpenseRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $this->financeService->record([
            ...$request->validated(),
            'entry_type' => FinancialEntryType::Expense->value,
            'recorded_by' => $request->user()->id,
        ]);

        $redirectRoute = $request->user()->canViewConfidentialFinance()
            ? 'web.finance.index'
            : 'dashboard';

        return redirect()->route($redirectRoute)
            ->with('success', 'Expense entry recorded.');
    }
}
