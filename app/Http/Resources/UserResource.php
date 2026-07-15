<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'phone' => $this->phone,
            'profile_photo_url' => $this->profile_photo_path
                ? url(Storage::disk('public')->url($this->profile_photo_path))
                : null,
            'is_active' => $this->is_active,
            'assigned_houses' => $this->whenLoaded('assignedHouses', fn () => $this->assignedHouses->map(fn ($house) => [
                'id' => $house->id,
                'name' => $house->name,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
