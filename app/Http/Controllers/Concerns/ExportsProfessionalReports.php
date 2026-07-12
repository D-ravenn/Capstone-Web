<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use App\Services\ReportPresentationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

trait ExportsProfessionalReports
{
    protected function downloadProfessionalPdf(array $report, string $type, ?User $user = null): Response
    {
        $presented = app(ReportPresentationService::class)->present($report, $type, $user);

        $pdf = Pdf::loadView('reports.generic', ['report' => $presented])
            ->setPaper('a4', $presented['orientation'] ?? 'portrait');

        $filename = str($report['title'])->slug().'-'.now()->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }
}
