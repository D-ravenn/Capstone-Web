<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Visitor
 */
class VisitorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visitor_name' => $this->visitor_name,
            'vehicle_info' => $this->vehicle_info,
            'purpose' => $this->purpose,
            'visit_date' => $this->visit_date->toDateString(),
            'time_in' => substr((string) $this->time_in, 0, 5),
            'time_out' => $this->time_out ? substr((string) $this->time_out, 0, 5) : null,
            'qr_code' => $this->qr_code,
            'sanitation_checklist' => $this->sanitation_checklist,
            'signature_url' => $this->signaturePublicUrl(),
            'is_checked_in' => $this->isCheckedIn(),
            'registered_by' => $this->whenLoaded('registrar', fn () => [
                'id' => $this->registrar->id,
                'name' => $this->registrar->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
