<?php

namespace App\Support;

use App\Exceptions\IdempotencyConflictException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/**
 * Shared helpers for creator-scoped client_uuid idempotency.
 */
final class ClientUuidIdempotency
{
    public static function normalizeUuid(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $uuid = trim((string) $value);

        return $uuid === '' ? null : $uuid;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function findOwned(string $modelClass, int $recordedBy, string $clientUuid): ?Model
    {
        return $modelClass::query()
            ->where('recorded_by', $recordedBy)
            ->where('client_uuid', $clientUuid)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $expected  Material fields from the request
     * @param  array<string, mixed>  $actual    Material fields from the stored record
     * @param  list<string>  $keys
     */
    public static function assertPayloadMatches(
        string $clientUuid,
        array $expected,
        array $actual,
        array $keys,
    ): void {
        foreach ($keys as $key) {
            $left = self::normalizeValue($expected[$key] ?? null);
            $right = self::normalizeValue($actual[$key] ?? null);

            if ($left !== $right) {
                throw new IdempotencyConflictException($clientUuid);
            }
        }
    }

    public static function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());

        // MySQL 1062 / Postgres 23505 / SQLite constraint failed
        return $driverCode === 1062
            || $sqlState === '23000'
            || $sqlState === '23505'
            || str_contains($message, 'unique')
            || str_contains($message, 'duplicate');
    }

    public static function normalizeValue(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->toDateString();
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return substr($value, 0, 10);
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_numeric($value)) {
            $number = (float) $value;
            if (abs($number - round($number)) < 0.0000001) {
                return (int) round($number);
            }

            return round($number, 4);
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }
}
