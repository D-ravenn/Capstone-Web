<?php

namespace App\Services;

use App\Models\FarmObservation;
use App\Models\User;
use App\Support\ClientUuidIdempotency;
use App\Support\IdempotentResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class FarmObservationService
{
    /** @var list<string> */
    private const FINGERPRINT_KEYS = [
        'poultry_batch_id',
        'observation',
        'environmental_conditions',
        'observed_signs',
        'temperature',
        'humidity',
        'remarks',
        'record_date',
    ];

    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return IdempotentResult<FarmObservation>
     */
    public function create(array $validated, User $user): IdempotentResult
    {
        $clientUuid = ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        unset($validated['client_uuid']);

        if ($clientUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(FarmObservation::class, $user->id, $clientUuid);
            if ($existing instanceof FarmObservation) {
                $this->assertFingerprint($clientUuid, $validated, $existing);

                return new IdempotentResult(
                    $existing->load(['batch.house', 'recorder']),
                    true,
                );
            }
        }

        try {
            $observation = DB::transaction(function () use ($validated, $user, $clientUuid) {
                return FarmObservation::create([
                    ...$validated,
                    'client_uuid' => $clientUuid,
                    'recorded_by' => $user->id,
                ]);
            });
        } catch (QueryException $exception) {
            if ($clientUuid === null || ! ClientUuidIdempotency::isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = ClientUuidIdempotency::findOwned(FarmObservation::class, $user->id, $clientUuid);
            if (! $existing instanceof FarmObservation) {
                throw $exception;
            }

            $this->assertFingerprint($clientUuid, $validated, $existing);

            return new IdempotentResult(
                $existing->load(['batch.house', 'recorder']),
                true,
            );
        }

        $loaded = $observation->load(['batch.house', 'recorder']);
        $this->notifications->notifyEnvironmentalObservation($loaded);

        $date = $loaded->record_date instanceof \Carbon\CarbonInterface
            ? $loaded->record_date->toDateString()
            : (string) $loaded->record_date;
        $this->notifications->resolveMissingEnvironmentalAlerts((int) $loaded->poultry_batch_id, $date);

        return new IdempotentResult($loaded, false);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertFingerprint(string $clientUuid, array $validated, FarmObservation $existing): void
    {
        ClientUuidIdempotency::assertPayloadMatches(
            $clientUuid,
            $validated,
            [
                'poultry_batch_id' => $existing->poultry_batch_id,
                'observation' => $existing->observation,
                'environmental_conditions' => $existing->environmental_conditions,
                'observed_signs' => $existing->observed_signs,
                'temperature' => $existing->temperature,
                'humidity' => $existing->humidity,
                'remarks' => $existing->remarks,
                'record_date' => $existing->record_date,
            ],
            self::FINGERPRINT_KEYS,
        );
    }
}
