<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Outcome of an optionally idempotent create.
 *
 * @template TModel of Model
 */
final class IdempotentResult
{
    /**
     * @param  TModel  $record
     */
    public function __construct(
        public readonly Model $record,
        public readonly bool $replayed,
    ) {}
}
