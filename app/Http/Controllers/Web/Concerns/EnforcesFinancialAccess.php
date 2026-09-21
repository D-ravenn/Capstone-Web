<?php

namespace App\Http\Controllers\Web\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait EnforcesFinancialAccess
{
    protected function blockConfidentialFinance(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        if ($user && ! $user->canViewConfidentialFinance()) {
            return redirect()->route('dashboard')
                ->with('error', 'Only the farm manager can access confidential financial information.');
        }

        return null;
    }

    protected function confidentialReportTypes(): array
    {
        return \App\Services\ReportScopeService::CONFIDENTIAL_REPORT_TYPES;
    }

    protected function isConfidentialReportType(string $type): bool
    {
        return in_array($type, $this->confidentialReportTypes(), true);
    }

    protected function operationalReportTypes(): array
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
            ['key' => 'manure-revenue', 'label' => 'Chicken Manure Revenue'],
            ['key' => 'expenses', 'label' => 'Operational Expenses'],
        ];
    }

    protected function managerReportTypes(): array
    {
        return [
            ...$this->operationalReportTypes(),
            ['key' => 'vitarich-revenue', 'label' => 'Vitarich Harvest Revenue'],
            ['key' => 'profit-summary', 'label' => 'Profit Summary'],
            ['key' => 'financial', 'label' => 'Farm Financial Summary'],
        ];
    }

    protected function reportTypesFor(User $user): array
    {
        return $user->canViewConfidentialFinance()
            ? $this->managerReportTypes()
            : $this->operationalReportTypes();
    }
}
