<?php

namespace App\Services;

use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\User;
use App\Support\ClientUuidIdempotency;
use App\Support\IdempotentResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class FeedRecordService
{
    /** @var list<string> */
    private const FINGERPRINT_KEYS = [
        'poultry_batch_id',
        'inventory_item_id',
        'quantity',
        'record_date',
        'remarks',
    ];

    public function __construct(
        private readonly InventoryStockService $stockService,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return IdempotentResult<FeedRecord>
     */
    public function create(array $validated, User $user): IdempotentResult
    {
        $clientUuid = ClientUuidIdempotency::normalizeUuid($validated['client_uuid'] ?? null);
        unset($validated['client_uuid']);

        if ($clientUuid !== null) {
            $existing = ClientUuidIdempotency::findOwned(FeedRecord::class, $user->id, $clientUuid);
            if ($existing instanceof FeedRecord) {
                $this->assertFingerprint($clientUuid, $validated, $existing);

                return new IdempotentResult(
                    $existing->load(['batch.house', 'item', 'recorder']),
                    true,
                );
            }
        }

        try {
            $record = DB::transaction(function () use ($validated, $user, $clientUuid) {
                $record = FeedRecord::create([
                    ...$validated,
                    'client_uuid' => $clientUuid,
                    'recorded_by' => $user->id,
                ]);

                $this->stockService->stockOut(
                    InventoryItem::findOrFail($validated['inventory_item_id']),
                    (float) $validated['quantity'],
                    $user,
                    "Feed record for batch {$record->batch->batch_code}",
                );

                return $record;
            });
        } catch (QueryException $exception) {
            if ($clientUuid === null || ! ClientUuidIdempotency::isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = ClientUuidIdempotency::findOwned(FeedRecord::class, $user->id, $clientUuid);
            if (! $existing instanceof FeedRecord) {
                throw $exception;
            }

            $this->assertFingerprint($clientUuid, $validated, $existing);

            return new IdempotentResult(
                $existing->load(['batch.house', 'item', 'recorder']),
                true,
            );
        }

        $loaded = $record->load(['batch.house', 'item', 'recorder']);
        $this->resolveAlertsAfterCreate($loaded);

        return new IdempotentResult($loaded, false);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertFingerprint(string $clientUuid, array $validated, FeedRecord $existing): void
    {
        ClientUuidIdempotency::assertPayloadMatches(
            $clientUuid,
            $validated,
            [
                'poultry_batch_id' => $existing->poultry_batch_id,
                'inventory_item_id' => $existing->inventory_item_id,
                'quantity' => $existing->quantity,
                'record_date' => $existing->record_date,
                'remarks' => $existing->remarks,
            ],
            self::FINGERPRINT_KEYS,
        );
    }

    private function resolveAlertsAfterCreate(FeedRecord $record): void
    {
        $date = $record->record_date instanceof \Carbon\CarbonInterface
            ? $record->record_date->toDateString()
            : (string) $record->record_date;

        $this->notifications->resolveMissingFeedAlerts((int) $record->poultry_batch_id, $date);
    }
}
