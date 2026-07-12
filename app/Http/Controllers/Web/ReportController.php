<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\ExportsProfessionalReports;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\PoultryBatch;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use BlocksFlockmanAccess;
    use ExportsProfessionalReports;

    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * @return array<int, array{key: string, label: string}>
     */
    public static function reportTypes(): array
    {
        return [
            ['key' => 'inventory', 'label' => 'Inventory Summary'],
            ['key' => 'low-stock', 'label' => 'Low-Stock Report'],
            ['key' => 'expiring-inventory', 'label' => 'Expiring Inventory'],
            ['key' => 'stock-movement', 'label' => 'Stock Movement History'],
            ['key' => 'mortality', 'label' => 'Mortality Report'],
            ['key' => 'feed', 'label' => 'Feed Consumption'],
            ['key' => 'medicine', 'label' => 'Medicine Usage'],
            ['key' => 'weight', 'label' => 'Weight Monitoring'],
            ['key' => 'environmental', 'label' => 'Environmental Report'],
            ['key' => 'visitors', 'label' => 'Visitor Log'],
            ['key' => 'batch-performance', 'label' => 'Batch Performance'],
            ['key' => 'vitarich-revenue', 'label' => 'Vitarich Harvest Revenue'],
            ['key' => 'manure-revenue', 'label' => 'Chicken Manure Revenue'],
            ['key' => 'expenses', 'label' => 'Operational Expenses'],
            ['key' => 'profit-summary', 'label' => 'Profit Summary'],
            ['key' => 'financial', 'label' => 'Farm Financial Summary'],
        ];
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $type = $request->string('type')->toString();
        $report = null;

        if ($type !== '') {
            $report = $this->buildReport($request, $type);
        }

        return view('web.reports.index', [
            'types' => self::reportTypes(),
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->get(['id', 'batch_code']),
            'filters' => $request->only(['type', 'date_from', 'date_to', 'batch_id']),
            'report' => $report,
            'selectedType' => $type,
        ]);
    }

    public function exportPdf(Request $request, string $type): Response|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $report = $this->buildReport($request, $type);

        return $this->downloadProfessionalPdf($report, $type, $request->user());
    }

    public function exportCsv(Request $request, string $type): StreamedResponse|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $report = $this->buildReport($request, $type);
        $filename = str($report['title'])->slug().'-'.now()->format('Ymd').'.csv';
        $rows = collect($report['rows'] ?? []);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($rows->isNotEmpty()) {
                fputcsv($out, array_keys($rows->first()));
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn ($v) => is_array($v) ? json_encode($v) : $v, $row));
                }
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(Request $request, string $type): array
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'batch_id' => ['nullable', 'integer', 'exists:poultry_batches,id'],
        ]);

        return match ($type) {
            'inventory' => $this->reportService->inventoryReport($request),
            'low-stock' => $this->reportService->lowStockReport($request),
            'expiring-inventory' => $this->reportService->expiringInventoryReport($request),
            'stock-movement' => $this->reportService->stockMovementReport($request),
            'mortality' => $this->reportService->mortalityReport($request),
            'feed' => $this->reportService->feedReport($request),
            'medicine' => $this->reportService->medicineReport($request),
            'weight' => $this->reportService->weightReport($request),
            'environmental' => $this->reportService->environmentalReport($request),
            'visitors' => $this->reportService->visitorReport($request),
            'batch-performance' => $this->reportService->batchPerformanceReport($request),
            'vitarich-revenue' => $this->reportService->vitarichRevenueReport($request),
            'manure-revenue' => $this->reportService->manureRevenueReport($request),
            'expenses' => $this->reportService->expenseReport($request),
            'profit-summary' => $this->reportService->profitSummaryReport($request),
            'financial' => $this->reportService->financialReport($request),
            default => abort(404, 'Unknown report type.'),
        };
    }
}
