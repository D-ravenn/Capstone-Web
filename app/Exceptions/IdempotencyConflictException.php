<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Same authenticated user + client_uuid reused with a materially different payload.
 */
class IdempotencyConflictException extends Exception
{
    public function __construct(
        public readonly string $clientUuid,
        string $message = 'This client_uuid was already used with a different payload.',
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'error' => 'idempotency_conflict',
            'client_uuid' => $this->clientUuid,
        ], 409);
    }
}
