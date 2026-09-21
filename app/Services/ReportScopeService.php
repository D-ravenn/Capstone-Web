<?php

namespace App\Services;

use App\Models\User;

/**
 * Role-scopes report payloads so confidential financial fields are never sent
 * to unauthorized users (Secretary, Flockman).
 */
class ReportScopeService
{
    /**
     * @var list<string>
     */
    public const CONFIDENTIAL_REPORT_TYPES = [
        'financial',
        'profit-summary',
        'vitarich-revenue',
    ];

    /**
     * @var list<string>
     */
    private const BATCH_PERFORMANCE_CONFIDENTIAL_FIELDS = [
        'vitarich_revenue',
        'manure_revenue',
        'expenses',
        'net_profit',
    ];

    /**
     * @var list<string>
     */
    private const WEIGHT_CONFIDENTIAL_FIELDS = [
        'price_per_kg',
        'projected_revenue',
    ];

    /**
     * @var list<string>
     */
    private const WEIGHT_CONFIDENTIAL_SUMMARY_KEYS = [
        'projected_revenue',
    ];

    public function canAccessReportType(User $user, string $type): bool
    {
        if ($user->isFlockman()) {
            return false;
        }

        if (in_array($type, self::CONFIDENTIAL_REPORT_TYPES, true)) {
            return $user->canViewConfidentialFinance();
        }

        return $user->isManager() || $user->isSecretary();
    }

    public function isConfidentialReportType(string $type): bool
    {
        return in_array($type, self::CONFIDENTIAL_REPORT_TYPES, true);
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    public function scopeReport(array $report, string $type, User $user): array
    {
        if ($user->canViewConfidentialFinance()) {
            return $report;
        }

        return match ($type) {
            'batch-performance', 'comparative' => $this->scopeBatchPerformanceReport($report),
            'weight' => $this->scopeWeightReport($report),
            default => $report,
        };
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    private function scopeBatchPerformanceReport(array $report): array
    {
        $report['rows'] = collect($report['rows'] ?? [])
            ->map(fn ($row) => $this->stripKeys((array) $row, self::BATCH_PERFORMANCE_CONFIDENTIAL_FIELDS))
            ->values()
            ->all();

        return $report;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    private function scopeWeightReport(array $report): array
    {
        $report['rows'] = collect($report['rows'] ?? [])
            ->map(fn ($row) => $this->stripKeys((array) $row, self::WEIGHT_CONFIDENTIAL_FIELDS))
            ->values()
            ->all();

        if (isset($report['summary']) && is_array($report['summary'])) {
            $report['summary'] = $this->stripKeys($report['summary'], self::WEIGHT_CONFIDENTIAL_SUMMARY_KEYS);
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function stripKeys(array $data, array $keys): array
    {
        return array_diff_key($data, array_flip($keys));
    }
}
