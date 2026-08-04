<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\User;
use App\Support\ClientUuidIdempotency;
use App\Support\IdempotentResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MedicineRecordService
{
    /** @var list<string> */
    private const FINGERPRINT_KEYS = [
        'poultry_batch_id',
        'inventory_item_id',
        'quantity',
        'dosage',
        'purpose',
        'record_date',
        'remarks',
    ];

    public function __construct(
        private readonly InventoryStockService $stockService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return IdempotentResult<MedicineRecord>
     */
    public function create(array $validated, User $user): IdempotentResult
    {
        $clientUuid = ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        unset($validated['client_uuid']);

        if ($clientUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(MedicineRecord::class, $user->id, $clientUuid);
            if ($existing instanceof MedicineRecord) {
                $this->assertFingerprint($clientUuid, $validated, $existing);

                return new IdempotentResult(
                    $existing->load(['batch.house', 'item', 'recorder']),
                    true,
                );
            }
        }

        try {
            $record = DB::transaction(function () use ($validated, $user, $clientUuid) {
                $record = MedicineRecord::create([
                    ...$validated,
                    'client_uuid' => $clientUuid,
                    'recorded_by' => $user->id,
                ]);

                $this->stockService->stockOut(
                    InventoryItem::findOrFail($validated['inventory_item_id']),
                    (float) $validated['quantity'],
                    $user,
                    "Medicine record for batch {$record->batch->batch_code}",
                );

                return $record;
            });
        } catch (QueryException $exception) {
            if ($clientUuid === null || ! ClientUuidIdempotency::isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = ClientUuidIdempotency::findOwned(MedicineRecord::class, $user->id, $clientUuid);
            if (! $existing instanceof MedicineRecord) {
                throw $exception;
            }

            $this->assertFingerprint($clientUuid, $validated, $existing);

            return new IdempotentResult(
                $existing->load(['batch.house', 'item', 'recorder']),
                true,
            );
        }

        $loaded = $record->load(['batch.house', 'item', 'recorder']);
        $this->notifications->resolveMissingMedicineAlerts((int) $loaded->poultry_batch_id);

        return new IdempotentResult($loaded, false);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertFingerprint(string $clientUuid, array $validated, MedicineRecord $existing): void
    {
        ClientUuidIdempotency::assertPayloadMatches(
            $clientUuid,
            $validated,
            [
                'poultry_batch_id' => $existing->poultry_batch_id,
                'inventory_item_id' => $existing->inventory_item_id,
                'quantity' => $existing->quantity,
                'dosage' => $existing->dosage,
                'purpose' => $existing->purpose,
                'record_date' => $existing->record_date,
                'remarks' => $existing->remarks,
            ],
            self::FINGERPRINT_KEYS,
        );
    }
}
