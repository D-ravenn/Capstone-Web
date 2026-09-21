<?php

namespace App\Services;

use App\Models\PoultryBatch;
use App\Models\User;
use App\Models\WeightRecord;
use App\Support\ClientUuidIdempotency;
use App\Support\IdempotentResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WeightRecordService
{
    /** @var list<string> */
    private const FINGERPRINT_KEYS = [
        'poultry_batch_id',
        'record_date',
        'avg_weight_kg',
        'birds_weighed',
        'remarks',
    ];

    public function __construct(
        private readonly WeightPricingService $weightPricing,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return IdempotentResult<WeightRecord>
     */
    public function create(array $validated, User $user): IdempotentResult
    {
        $clientUuid = ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        unset($validated['client_uuid']);

        $batch = PoultryBatch::query()->findOrFail($validated['poultry_batch_id']);

        if (! $batch->isGrowing()) {
            throw ValidationException::withMessages([
                'poultry_batch_id' => ['Weight can only be recorded for growing batches.'],
            ]);
        }

        $avg = (float) $validated['avg_weight_kg'];
        $birds = array_key_exists('birds_weighed', $validated) && $validated['birds_weighed'] !== null
            ? (int) $validated['birds_weighed']
            : (int) $batch->current_population;

        $validated['avg_weight_kg'] = $avg;
        $validated['birds_weighed'] = $birds;
        $validated['estimated_total_kg'] = round($avg * $birds, 2);
        $validated['weight_category'] = $this->weightPricing->categoryLabel($avg);

        if ($clientUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(WeightRecord::class, $user->id, $clientUuid);
            if ($existing instanceof WeightRecord) {
                $this->assertFingerprint($clientUuid, $validated, $existing);

                return new IdempotentResult(
                    $existing->load(['batch.house', 'recorder']),
                    true,
                );
            }
        }

        try {
            $record = DB::transaction(function () use ($validated, $user, $clientUuid) {
                return WeightRecord::create([
                    'poultry_batch_id' => $validated['poultry_batch_id'],
                    'record_date' => $validated['record_date'],
                    'avg_weight_kg' => $validated['avg_weight_kg'],
                    'birds_weighed' => $validated['birds_weighed'],
                    'estimated_total_kg' => $validated['estimated_total_kg'],
                    'weight_category' => $validated['weight_category'],
                    'remarks' => $validated['remarks'] ?? null,
                    'recorded_by' => $user->id,
                    'client_uuid' => $clientUuid,
                ]);
            });
        } catch (QueryException $exception) {
            if ($clientUuid === null || ! ClientUuidIdempotency::isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = ClientUuidIdempotency::findOwned(WeightRecord::class, $user->id, $clientUuid);
            if (! $existing instanceof WeightRecord) {
                throw $exception;
            }

            $this->assertFingerprint($clientUuid, $validated, $existing);

            return new IdempotentResult(
                $existing->load(['batch.house', 'recorder']),
                true,
            );
        }

        return new IdempotentResult(
            $record->load(['batch.house', 'recorder']),
            false,
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertFingerprint(string $clientUuid, array $validated, WeightRecord $existing): void
    {
        ClientUuidIdempotency::assertPayloadMatches(
            $clientUuid,
            $validated,
            [
                'poultry_batch_id' => $existing->poultry_batch_id,
                'record_date' => $existing->record_date,
                'avg_weight_kg' => $existing->avg_weight_kg,
                'birds_weighed' => $existing->birds_weighed,
                'remarks' => $existing->remarks,
            ],
            self::FINGERPRINT_KEYS,
        );
    }
}
