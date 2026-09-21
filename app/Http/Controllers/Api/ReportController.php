<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ExportsProfessionalReports;
use App\Http\Controllers\Controller;
use App\Services\ReportScopeService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    use ExportsProfessionalReports;

    /**
     * @var list<array{key: string, label: string}>
     */
    private const ALL_TYPES = [
        ['key' => 'inventory', 'label' => 'Inventory Report'],
        ['key' => 'low-stock', 'label' => 'Low-Stock Report'],
        ['key' => 'expiring-inventory', 'label' => 'Expiring Inventory'],
        ['key' => 'stock-movement', 'label' => 'Stock Movement History'],
        ['key' => 'mortality', 'label' => 'Mortality Report'],
        ['key' => 'feed', 'label' => 'Feed Report'],
        ['key' => 'medicine', 'label' => 'Medicine Report'],
        ['key' => 'weight', 'label' => 'Weight Monitoring'],
        ['key' => 'environmental', 'label' => 'Environmental Report'],
        ['key' => 'visitors', 'label' => 'Visitor Log'],
        ['key' => 'batch-performance', 'label' => 'Batch Performance'],
        ['key' => 'comparative', 'label' => 'Comparative Report'],
        ['key' => 'financial', 'label' => 'Simple Financial Summary'],
    ];

    public function __construct(
        private readonly ReportService $reportService,
        private readonly ReportScopeService $reportScope,
    ) {}

    public function types(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $types = collect(self::ALL_TYPES)
            ->filter(fn (array $type) => $this->reportScope->canAccessReportType($user, $type['key']))
            ->values()
            ->all();

        return response()->json(['types' => $types]);
    }

    public function show(Request $request, string $type): JsonResponse
    {
        return response()->json($this->buildReport($request, $type));
    }

    public function exportPdf(Request $request, string $type): Response
    {
        $report = $this->buildReport($request, $type);

        return $this->downloadProfessionalPdf($report, $type, $request->user());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(Request $request, string $type): array
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        if (! $this->reportScope->canAccessReportType($user, $type)) {
            abort(403, 'You are not authorized to access this report.');
        }

        $request->validate([
            'type' => ['sometimes'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'batch_id' => ['nullable', 'integer', 'exists:poultry_batches,id'],
        ]);

        $report = match ($type) {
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
            'comparative' => $this->reportService->comparativeReport($request),
            'financial' => $this->reportService->financialReport($request),
            default => abort(404, 'Unknown report type.'),
        };

        return $this->reportScope->scopeReport($report, $type, $user);
    }
}
