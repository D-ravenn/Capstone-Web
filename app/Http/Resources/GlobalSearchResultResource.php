<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Normalized global search hit.
 *
 * @mixin array<string, mixed>
 */
class GlobalSearchResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => $this['type'],
            'id' => $this['id'],
            'title' => $this['title'],
            'subtitle' => $this['subtitle'] ?? null,
            'status' => $this['status'] ?? null,
            'status_label' => $this['status_label'] ?? null,
            'icon' => $this['icon'] ?? null,
            'destination' => $this['destination'] ?? null,
            'metadata' => $this['metadata'] ?? (object) [],
        ];
    }
}
