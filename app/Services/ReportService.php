<?php

namespace App\Services;

use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\FinancialTransaction;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\MedicineRecord;
use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\Visitor;
use App\Models\WeightRecord;
use App\Enums\ExpenseCategory;
use App\Enums\RevenueCategory;
use Illuminate\Http\Request;

class ReportService
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly WeightPricingService $weightPricingService,
        private readonly BatchAnalyticsService $batchAnalyticsService,
    ) {}
    /**
     * @return array<string, mixed>
     */
    public function inventoryReport(Request $request): array
    {
        $items = InventoryItem::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'category' => $item->category->value,
                'current_stock' => $item->current_stock,
                'reorder_level' => $item->reorder_level,
                'critical_level' => $item->critical_level,
                'expires_at' => $item->expires_at?->toDateString(),
                'days_remaining' => $item->daysUntilExpiry(),
                'unit' => $item->unit,
                'is_low_stock' => $item->isLowStock(),
                'is_critical' => $item->isCriticalStock(),
                'is_out_of_stock' => (float) $item->current_stock <= 0,
            ]);

        return [
            'title' => 'Inventory Report',
            'generated_at' => now()->toIso8601String(),
            'summary' => [
                'total_items' => $items->count(),
                'low_stock_items' => $items->where('is_low_stock', true)->count(),
                'critical_items' => $items->where('is_critical', true)->count(),
                'out_of_stock_items' => $items->where('is_out_of_stock', true)->count(),
                'expiring_items' => $items->whereNotNull('days_remaining')->where('days_remaining', '<=', 30)->count(),
                'inventory_value_available' => false,
            ],
            'rows' => $items->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lowStockReport(Request $request): array
    {
        $items = collect($this->inventoryReport($request)['rows'])
            ->where('is_low_stock', true)
            ->values();

        return [
            'title' => 'Low-Stock Inventory Report',
            'generated_at' => now()->toIso8601String(),
            'summary' => ['low_stock_items' => $items->count()],
            'rows' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expiringInventoryReport(Request $request): array
    {
        $days = $request->integer('days', 30);
        $items = InventoryItem::query()
            ->expiringSoon($days)
            ->orderBy('expires_at')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'category' => $item->category->value,
                'current_stock' => $item->current_stock,
                'unit' => $item->unit,
                'expires_at' => $item->expires_at?->toDateString(),
                'days_remaining' => $item->daysUntilExpiry(),
            ]);

        return [
            'title' => 'Expiring Inventory Report',
            'generated_at' => now()->toIso8601String(),
            'summary' => ['expiring_items' => $items->count(), 'window_days' => $days],
            'rows' => $items->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stockMovementReport(Request $request): array
    {
        $rows = InventoryTransaction::query()
            ->with(['item', 'recorder'])
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest('id')
            ->limit(500)
            ->get()
            ->map(fn ($tx) => [
                'date' => $tx->created_at?->toDateString(),
                'item' => $tx->item?->name,
                'type' => $tx->type->value ?? $tx->type,
                'quantity' => $tx->quantity,
                'stock_after' => $tx->stock_after,
                'recorded_by' => $tx->recorder?->name,
                'remarks' => $tx->remarks,
            ]);

        return [
            'title' => 'Stock Movement History',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => ['transaction_count' => $rows->count()],
            'rows' => $rows->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function mortalityReport(Request $request): array
    {
        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        $batch = $batchId ? PoultryBatch::query()->with('house')->find($batchId) : null;

        $records = $this->mortalityQuery($request)
            ->with(['batch.house', 'recorder', 'images'])
            ->withCount('images')
            ->get()
            ->map(fn ($record) => [
                'record_date' => $record->record_date->toDateString(),
                'batch_code' => $record->batch->batch_code,
                'house_name' => $record->batch->house?->name,
                'death_count' => $record->death_count,
                'deaths_am' => $record->deaths_am,
                'deaths_pm' => $record->deaths_pm,
                'cause' => $record->cause,
                'recorded_by' => $record->recorder?->name,
                'photo_count' => (int) $record->images_count,
                'photo_evidence' => $record->images->map(fn ($image) => [
                    'path' => $image->image_path,
                    'original_name' => $image->original_name,
                    'record_date' => $record->record_date->toDateString(),
                    'batch_code' => $record->batch->batch_code,
                    'house_name' => $record->batch->house?->name,
                ])->values()->all(),
            ]);

        $batchPopulation = $batch
            ? max(1, (int) $batch->bird_count)
            : max(1, (int) PoultryBatch::query()
                ->whereIn('batch_code', $records->pluck('batch_code')->filter()->unique())
                ->sum('bird_count'));
        $mortalityRate = round(($records->sum('death_count') / $batchPopulation) * 100, 2);

        $summary = [
            'total_deaths' => $records->sum('death_count'),
            'mortality_rate_percent' => $mortalityRate,
            'incident_count' => $records->count(),
            'total_photos' => $records->sum('photo_count'),
            'incidents_with_photos' => $records->where('photo_count', '>', 0)->count(),
        ];

        if ($batch) {
            $summary['batch_code'] = $batch->batch_code;
            $summary['house_name'] = $batch->house?->name;
            $summary['batch_mortality_photos'] = (int) $records->sum('photo_count');
        }

        return [
            'title' => 'Mortality Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => $summary,
            'rows' => $records->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function feedReport(Request $request): array
    {
        $records = $this->feedQuery($request)
            ->with(['batch', 'item', 'recorder'])
            ->get()
            ->map(fn ($record) => [
                'record_date' => $record->record_date->toDateString(),
                'batch_code' => $record->batch->batch_code,
                'item_name' => $record->item->name,
                'quantity' => $record->quantity,
                'unit' => $record->item->unit,
                'recorded_by' => $record->recorder?->name,
            ]);

        return [
            'title' => 'Feed Consumption Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'total_quantity' => round($records->sum('quantity'), 2),
                'record_count' => $records->count(),
            ],
            'rows' => $records->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function medicineReport(Request $request): array
    {
        $records = $this->medicineQuery($request)
            ->with(['batch', 'item', 'recorder'])
            ->get()
            ->map(fn ($record) => [
                'record_date' => $record->record_date->toDateString(),
                'batch_code' => $record->batch->batch_code,
                'item_name' => $record->item->name,
                'quantity' => $record->quantity,
                'dosage' => $record->dosage,
                'purpose' => $record->purpose,
                'expires_at' => $record->item?->expires_at?->toDateString(),
                'days_remaining' => $record->item?->daysUntilExpiry(),
                'recorded_by' => $record->recorder?->name,
            ]);

        $medicineCost = (float) FinancialTransaction::query()
            ->expense()
            ->where('category', ExpenseCategory::Medicine->value)
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('transaction_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('transaction_date', '<=', $request->string('date_to')))
            ->sum('amount');

        return [
            'title' => 'Medicine Administration Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'total_quantity' => round($records->sum('quantity'), 2),
                'record_count' => $records->count(),
                'medicine_cost' => round($medicineCost, 2),
                'expiring_medicines' => $records->whereNotNull('days_remaining')->where('days_remaining', '<=', 30)->count(),
            ],
            'rows' => $records->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function environmentalReport(Request $request): array
    {
        $rows = FarmObservation::query()
            ->with(['batch.house', 'recorder'])
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date')
            ->get()
            ->map(fn ($o) => [
                'record_date' => $o->record_date->toDateString(),
                'batch_code' => $o->batch?->batch_code,
                'house_name' => $o->batch?->house?->name,
                'temperature' => $o->temperature,
                'humidity' => $o->humidity,
                'environmental_conditions' => $o->environmental_conditions,
                'observation' => $o->observation,
                'recorded_by' => $o->recorder?->name,
            ]);

        return [
            'title' => 'Environmental Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => ['record_count' => $rows->count()],
            'rows' => $rows->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function visitorReport(Request $request): array
    {
        $rows = Visitor::query()
            ->with('registrar')
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('visit_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('visit_date', '<=', $request->string('date_to')))
            ->latest('visit_date')
            ->latest('id')
            ->get()
            ->map(fn ($v) => [
                'visit_date' => $v->visit_date->toDateString(),
                'visitor_name' => $v->visitor_name,
                'qr_code' => $v->qr_code,
                'purpose' => $v->purpose,
                'time_in' => $v->time_in,
                'time_out' => $v->time_out,
                'vehicle_info' => $v->vehicle_info,
                'registered_by' => $v->registrar?->name,
            ]);

        return [
            'title' => 'Visitor Log Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'visitor_count' => $rows->count(),
                'still_checked_in' => $rows->whereNull('time_out')->count(),
            ],
            'rows' => $rows->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function batchPerformanceReport(Request $request): array
    {
        $batches = PoultryBatch::query()
            ->with(['house', 'flockmen'])
            ->when($request->filled('batch_id'),
                fn ($q) => $q->whereKey($request->integer('batch_id')))
            ->orderByDesc('arrival_date')
            ->get()
            ->map(function (PoultryBatch $batch) use ($request) {
                $analytics = $this->batchAnalyticsService->forBatch($batch);
                $mortality = (int) $this->mortalityQuery($request)
                    ->where('poultry_batch_id', $batch->id)
                    ->sum('death_count');
                $feed = (float) $this->feedQuery($request)
                    ->where('poultry_batch_id', $batch->id)
                    ->sum('quantity');
                $medicine = (float) $this->medicineQuery($request)
                    ->where('poultry_batch_id', $batch->id)
                    ->sum('quantity');
                $avgWeight = $batch->averageWeightKg();
                $initial = $batch->bird_count ?: 1;
                $mortalityRate = round(($mortality / $initial) * 100, 2);
                $mortalityPhotos = (int) MortalityImage::query()
                    ->whereHas('record', fn ($q) => $q
                        ->where('poultry_batch_id', $batch->id)
                        ->when($request->filled('date_from'),
                            fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
                        ->when($request->filled('date_to'),
                            fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to'))))
                    ->count();

                return [
                    'batch_code' => $batch->batch_code,
                    'breed' => $batch->breed,
                    'house_name' => $batch->house?->name,
                    'flockmen' => $batch->flockmen->pluck('name')->implode(', '),
                    'arrival_date' => $batch->arrival_date?->toDateString(),
                    'expected_harvest_date' => $batch->expected_harvest_date?->toDateString(),
                    'status' => $batch->status->value,
                    'bird_count' => $batch->bird_count,
                    'current_population' => $batch->current_population,
                    'birds_sold' => (int) ($analytics['birds_sold'] ?? 0),
                    'harvest_recovery_count' => $batch->harvestRecoveryCount(),
                    'mortality_count' => $mortality,
                    'mortality_rate_percent' => $mortalityRate,
                    'mortality_photo_count' => $mortalityPhotos,
                    'feed_consumed' => round($feed, 2),
                    'medicine_usage' => round($medicine, 2),
                    'avg_weight_kg' => $avgWeight ? round($avgWeight, 3) : null,
                    'feed_per_bird' => $batch->current_population > 0
                        ? round($feed / $batch->current_population, 3)
                        : 0,
                    'vitarich_revenue' => (float) ($analytics['vitarich_revenue'] ?? 0),
                    'manure_revenue' => (float) ($analytics['manure_revenue'] ?? 0),
                    'expenses' => (float) ($analytics['total_expenses'] ?? 0),
                    'net_profit' => (float) ($analytics['estimated_profit'] ?? 0),
                    'integrator' => $batch->supplier_company ?? 'Vitarich',
                    'age_days' => $batch->ageInDays(),
                    'performance_badge' => $this->performanceBadge($mortalityRate, (float) ($avgWeight ?? 0)),
                    'remarks' => $batch->remarks,
                ];
            });

        return [
            'title' => 'Batch Performance Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'batch_count' => $batches->count(),
                'total_mortality' => $batches->sum('mortality_count'),
                'total_mortality_photos' => $batches->sum('mortality_photo_count'),
            ],
            'rows' => $batches->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function comparativeReport(Request $request): array
    {
        $performance = collect($this->batchPerformanceReport($request)['rows']);

        return [
            'title' => 'Comparative Batch Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'highest_mortality_rate' => $performance->max('mortality_rate_percent') ?? 0,
                'lowest_mortality_rate' => $performance->min('mortality_rate_percent') ?? 0,
                'highest_feed_consumed' => $performance->max('feed_consumed') ?? 0,
            ],
            'rows' => $performance->sortByDesc('mortality_rate_percent')->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function weightReport(Request $request): array
    {
        $rows = WeightRecord::query()
            ->with(['batch.poultryHouse', 'recorder'])
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to')))
            ->orderByDesc('record_date')
            ->get()
            ->map(fn (WeightRecord $record) => [
                'record_date' => $record->record_date?->toDateString(),
                'batch_code' => $record->batch?->batch_code,
                'house_name' => $record->batch?->poultryHouse?->name,
                'sample_size' => $record->birds_weighed,
                'avg_weight_kg' => round($record->avg_weight_kg, 3),
                'estimated_total_kg' => $record->estimated_total_kg,
                'price_per_kg' => $this->weightPricingService->pricePerKg((float) $record->avg_weight_kg),
                'projected_revenue' => $this->weightPricingService->estimateRevenue(
                    (float) ($record->estimated_total_kg ?? 0),
                    (float) $record->avg_weight_kg
                ),
                'weight_category' => $record->weight_category,
                'recorded_by' => $record->recorder?->name,
                'notes' => $record->remarks,
            ]);

        return [
            'title' => 'Weight Monitoring Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'record_count' => $rows->count(),
                'avg_weight_kg' => round((float) $rows->avg('avg_weight_kg'), 3),
                'latest_avg_weight_kg' => (float) data_get($rows->sortByDesc('record_date')->first(), 'avg_weight_kg', 0),
                'highest_avg_weight_kg' => (float) ($rows->max('avg_weight_kg') ?? 0),
                'lowest_avg_weight_kg' => (float) ($rows->min('avg_weight_kg') ?? 0),
                'total_estimated_kg' => round((float) $rows->sum('estimated_total_kg'), 1),
                'projected_revenue' => round((float) $rows->sum('projected_revenue'), 2),
            ],
            'rows' => $rows->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function vitarichRevenueReport(Request $request): array
    {
        return $this->revenueCategoryReport(
            $request,
            RevenueCategory::VitarichSales,
            'Vitarich Harvest Revenue Report'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function manureRevenueReport(Request $request): array
    {
        return $this->revenueCategoryReport(
            $request,
            RevenueCategory::ManureSales,
            'Chicken Manure Revenue Report'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function profitSummaryReport(Request $request): array
    {
        $from = $request->string('date_from')->toString() ?: now()->subMonths(3)->startOfMonth()->toDateString();
        $to = $request->string('date_to')->toString() ?: now()->endOfMonth()->toDateString();
        $summary = $this->financeService->summary($from, $to);

        return [
            'title' => 'Profit Summary Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'total_revenue' => $summary['total_revenue'],
                'vitarich_revenue' => $summary['vitarich_sales'],
                'manure_revenue' => $summary['manure_sales'],
                'operational_expenses' => $summary['total_expenses'],
                'estimated_net_profit' => $summary['net_profit'],
                'monthly_trends' => $this->financeService->monthlyTrends(6),
                'note' => 'Operational monitoring only — not full accounting.',
            ],
            'rows' => collect([
                ['category' => 'Total revenue', 'amount' => $summary['total_revenue']],
                ['category' => 'Vitarich harvest revenue', 'amount' => $summary['vitarich_sales']],
                ['category' => 'Chicken manure revenue', 'amount' => $summary['manure_sales']],
                ['category' => 'Operational expenses', 'amount' => $summary['total_expenses']],
                ['category' => 'Estimated net profit', 'amount' => $summary['net_profit']],
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseReport(Request $request): array
    {
        $rows = FinancialTransaction::query()
            ->expense()
            ->with(['recorder'])
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('transaction_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('transaction_date', '<=', $request->string('date_to')))
            ->orderByDesc('transaction_date')
            ->get()
            ->map(fn (FinancialTransaction $tx) => [
                'transaction_date' => $tx->transaction_date?->toDateString(),
                'category' => $tx->categoryLabel(),
                'amount' => round($tx->amount, 2),
                'description' => $tx->description,
                'recorded_by' => $tx->recorder?->name,
            ]);

        return [
            'title' => 'Operational Expense Report',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'transaction_count' => $rows->count(),
                'total_expenses' => round((float) $rows->sum('amount'), 2),
            ],
            'rows' => $rows->values(),
        ];
    }

    /**
     * Simple financial summary (not full accounting).
     *
     * @return array<string, mixed>
     */
    public function financialReport(Request $request): array
    {
        $from = $request->string('date_from')->toString() ?: now()->subMonths(3)->startOfMonth()->toDateString();
        $to = $request->string('date_to')->toString() ?: now()->endOfMonth()->toDateString();
        $summary = $this->financeService->summary($from, $to);
        $expenseBreakdown = $this->financeService->expenseBreakdown($from, $to);

        $rows = collect([
            ['category' => 'Total revenue', 'amount' => $summary['total_revenue']],
            ['category' => 'Vitarich harvest revenue', 'amount' => $summary['vitarich_sales']],
            ['category' => 'Chicken manure revenue', 'amount' => $summary['manure_sales']],
        ]);

        foreach ($expenseBreakdown as $expense) {
            $rows->push(['category' => $expense['label'], 'amount' => $expense['amount']]);
        }

        $rows->push(['category' => 'Estimated net profit', 'amount' => $summary['net_profit']]);

        $revenueTransactions = FinancialTransaction::query()
            ->revenue()
            ->with('batch.poultryHouse')
            ->whereBetween('transaction_date', [$from, $to])
            ->get();
        $topBatch = $revenueTransactions
            ->whereNotNull('poultry_batch_id')
            ->groupBy(fn ($tx) => $tx->batch?->batch_code)
            ->map(fn ($group) => $group->sum('amount'))
            ->sortDesc();
        $topHouse = $revenueTransactions
            ->filter(fn ($tx) => $tx->batch?->poultryHouse)
            ->groupBy(fn ($tx) => $tx->batch->poultryHouse->name)
            ->map(fn ($group) => $group->sum('amount'))
            ->sortDesc();
        $highestWeight = WeightRecord::query()
            ->with('batch')
            ->whereBetween('record_date', [$from, $to])
            ->orderByDesc('avg_weight_kg')
            ->first();
        $topManure = $revenueTransactions
            ->where('category', RevenueCategory::ManureSales->value)
            ->groupBy(fn ($tx) => $tx->buyer_name ?: 'Unspecified buyer')
            ->map(fn ($group) => $group->sum('amount'))
            ->sortDesc();

        return [
            'title' => 'Farm Financial Summary',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'total_revenue' => $summary['total_revenue'],
                'vitarich_revenue' => $summary['vitarich_sales'],
                'manure_revenue' => $summary['manure_sales'],
                'operational_expenses' => $summary['total_expenses'],
                'estimated_net_profit' => $summary['net_profit'],
                'top_performing_batch' => $topBatch->keys()->first(),
                'top_performing_batch_revenue' => $topBatch->first(),
                'best_poultry_house' => $topHouse->keys()->first(),
                'best_poultry_house_revenue' => $topHouse->first(),
                'highest_weight_batch' => $highestWeight?->batch?->batch_code,
                'highest_average_weight_kg' => $highestWeight?->avg_weight_kg,
                'highest_manure_buyer' => $topManure->keys()->first(),
                'highest_manure_revenue' => $topManure->first(),
                'monthly_trends' => $this->financeService->monthlyTrends(6),
                'note' => 'Operational monitoring only. This system does not replace accounting software.',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function revenueCategoryReport(Request $request, RevenueCategory $category, string $title): array
    {
        $rows = FinancialTransaction::query()
            ->revenue()
            ->where('category', $category->value)
            ->with(['batch.poultryHouse', 'recorder'])
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('transaction_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('transaction_date', '<=', $request->string('date_to')))
            ->orderByDesc('transaction_date')
            ->get()
            ->map(function (FinancialTransaction $tx) use ($category) {
                $row = [
                    'transaction_date' => $tx->transaction_date?->toDateString(),
                    'batch_code' => $tx->batch?->batch_code,
                    'buyer_name' => $tx->buyer_name,
                    'quantity' => $tx->quantity,
                    'unit_price' => $tx->unit_price,
                    'amount' => round($tx->amount, 2),
                    'description' => $tx->description,
                    'recorded_by' => $tx->recorder?->name,
                ];

                if ($category === RevenueCategory::VitarichSales) {
                    $row = array_merge([
                        'birds_supplied' => $tx->batch?->bird_count,
                        'birds_sold' => $tx->batch?->birds_harvested,
                        'avg_harvest_weight_kg' => $tx->batch?->avg_harvest_weight_kg,
                        'kilograms_sold' => $tx->batch?->total_harvest_kg ?? $tx->quantity,
                    ], $row);
                }

                return $row;
            });

        return [
            'title' => $title,
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'transaction_count' => $rows->count(),
                'total_amount' => round((float) $rows->sum('amount'), 2),
            ],
            'rows' => $rows->values(),
        ];
    }

    /**
     * @deprecated Use financialReport() with FinanceService data.
     *
     * @return array<string, mixed>
     */
    public function legacyEstimatedFinancialReport(Request $request): array
    {
        $feedQty = (float) $this->feedQuery($request)->sum('quantity');
        $medicineQty = (float) $this->medicineQuery($request)->sum('quantity');

        // Unit costs are optional estimates from request or defaults for operational visibility.
        $feedUnitCost = (float) ($request->input('feed_unit_cost', 25));
        $medicineUnitCost = (float) ($request->input('medicine_unit_cost', 50));
        $otherExpenses = (float) ($request->input('other_expenses', 0));
        $estimatedRevenue = (float) ($request->input('estimated_revenue', 0));

        $feedExpenses = round($feedQty * $feedUnitCost, 2);
        $medicineExpenses = round($medicineQty * $medicineUnitCost, 2);
        $totalExpenses = round($feedExpenses + $medicineExpenses + $otherExpenses, 2);
        $profitLoss = round($estimatedRevenue - $totalExpenses, 2);

        return [
            'title' => 'Simple Financial Summary',
            'generated_at' => now()->toIso8601String(),
            'filters' => $this->filters($request),
            'summary' => [
                'feed_expenses' => $feedExpenses,
                'medicine_expenses' => $medicineExpenses,
                'operational_expenses' => $otherExpenses,
                'estimated_revenue' => $estimatedRevenue,
                'estimated_profit_loss' => $profitLoss,
                'note' => 'Estimates only. This system does not replace accounting software.',
            ],
            'rows' => collect([
                ['category' => 'Feed expenses', 'amount' => $feedExpenses],
                ['category' => 'Medicine expenses', 'amount' => $medicineExpenses],
                ['category' => 'Other operational expenses', 'amount' => $otherExpenses],
                ['category' => 'Estimated revenue', 'amount' => $estimatedRevenue],
                ['category' => 'Estimated profit/loss', 'amount' => $profitLoss],
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function filters(Request $request): array
    {
        return array_filter([
            'date_from' => $request->string('date_from')->toString() ?: null,
            'date_to' => $request->string('date_to')->toString() ?: null,
            'batch_id' => $request->filled('batch_id')
                ? (string) $request->integer('batch_id')
                : null,
        ]);
    }

    private function performanceBadge(float $mortalityRate, float $averageWeight): string
    {
        if ($mortalityRate <= 2 && $averageWeight >= 1.8) {
            return 'Excellent';
        }

        if ($mortalityRate <= 3.5 && $averageWeight >= 1.5) {
            return 'Good';
        }

        if ($mortalityRate <= 5) {
            return 'Average';
        }

        return 'Needs Attention';
    }

    private function mortalityQuery(Request $request)
    {
        return MortalityRecord::query()
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date');
    }

    private function feedQuery(Request $request)
    {
        return FeedRecord::query()
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date');
    }

    private function medicineQuery(Request $request)
    {
        return MedicineRecord::query()
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date');
    }
}
