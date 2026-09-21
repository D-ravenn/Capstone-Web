<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Models\PoultryBatch;
use RuntimeException;

/**
 * Single source of truth for the batch Harvest operation.
 *
 * Used by both the web Harvest form (WeightRecordController) and the
 * mobile Harvest API (PoultryBatchController) so both entry points
 * record the exact same operational data and calculation.
 *
 * Financial settlement (price, revenue, Vitarich payment) is intentionally
 * kept out of this service — Harvest only records the operational event.
 */
class HarvestBatchService
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Record the harvest of a growing batch.
     *
     * @param  array{harvest_date: string, birds_harvested: int|string, avg_harvest_weight_kg: float|string, harvest_buyer?: string|null}  $data
     *
     * @throws RuntimeException when the batch is not currently growing
     */
    public function harvest(PoultryBatch $poultryBatch, array $data): PoultryBatch
    {
        if (! $poultryBatch->isGrowing()) {
            throw new RuntimeException('Only growing batches can be harvested.');
        }

        $birds = (int) $data['birds_harvested'];
        $avgWeight = (float) $data['avg_harvest_weight_kg'];
        $totalKg = round($birds * $avgWeight, 2);

        $poultryBatch->update([
            'status' => BatchStatus::Harvested,
            'harvest_date' => $data['harvest_date'],
            'harvest_buyer' => $data['harvest_buyer'] ?? 'Vitarich',
            'birds_harvested' => $birds,
            'avg_harvest_weight_kg' => $avgWeight,
            'total_harvest_kg' => $totalKg,
            'harvest_price_per_kg' => null,
            'estimated_harvest_revenue' => null,
            'expected_harvest_date' => $poultryBatch->expected_harvest_date ?? $data['harvest_date'],
        ]);

        $this->notificationService->resolveBatchLifecycleAlerts($poultryBatch->id);

        return $poultryBatch->fresh();
    }
}
