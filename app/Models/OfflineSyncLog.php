<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'device_id',
    'direction',
    'records_count',
    'payload_summary',
    'synced_at',
])]
class OfflineSyncLog extends Model
{
    protected function casts(): array
    {
        return [
            'payload_summary' => 'array',
            'synced_at' => 'datetime',
            'records_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
