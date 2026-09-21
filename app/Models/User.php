<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'profile_photo_path', 'is_active', 'dashboard_layout'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'dashboard_layout' => 'array',
        ];
    }

    public function assignedBatches(): BelongsToMany
    {
        return $this->belongsToMany(PoultryBatch::class, 'batch_assignments')->withTimestamps();
    }

    public function assignedHouses(): BelongsToMany
    {
        return $this->belongsToMany(PoultryHouse::class, 'house_assignments')->withTimestamps();
    }

    /**
     * Batches a flockman may view or record against — derived from house staff.
     *
     * @return list<int>
     */
    public function accessibleBatchIds(): array
    {
        if (! $this->isFlockman()) {
            return PoultryBatch::query()->pluck('id')->all();
        }

        $houseIds = $this->assignedHouses()->pluck('poultry_houses.id');

        return PoultryBatch::query()
            ->whereIn('poultry_house_id', $houseIds)
            ->pluck('id')
            ->all();
    }

    public function canAccessBatch(PoultryBatch $batch): bool
    {
        if (! $this->isFlockman()) {
            return true;
        }

        return $this->assignedHouses()
            ->whereKey($batch->poultry_house_id)
            ->exists();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isSecretary(): bool
    {
        return $this->role === UserRole::Secretary;
    }

    public function isFlockman(): bool
    {
        return $this->role === UserRole::Flockman;
    }

    public function canViewConfidentialFinance(): bool
    {
        return $this->isManager();
    }

    public function canRecordVitarichSettlement(): bool
    {
        return $this->isManager();
    }

    public function canRecordOperationalRevenue(): bool
    {
        return $this->isManager() || $this->isSecretary();
    }

    public function canRecordExpenses(): bool
    {
        return $this->isManager() || $this->isSecretary();
    }

    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('profile_photo_path')) {
                $previous = $user->getOriginal('profile_photo_path');
                if (is_string($previous) && $previous !== '') {
                    Storage::disk('public')->delete($previous);
                }
            }
        });
    }
}
