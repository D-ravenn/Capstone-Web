<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\UserRole;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PoultryHouseService
{
    public function create(array $data, ?UploadedFile $image = null, array $flockmanIds = []): PoultryHouse
    {
        return DB::transaction(function () use ($data, $image, $flockmanIds) {
            if ($image) {
                $data['image_path'] = $this->storeImage($image);
            }

            $house = PoultryHouse::create($data);
            $this->syncFlockmen($house, $flockmanIds);

            return $house->refresh()->load('flockmen');
        });
    }

    public function update(
        PoultryHouse $house,
        array $data,
        ?UploadedFile $image = null,
        ?array $flockmanIds = null,
    ): PoultryHouse {
        return DB::transaction(function () use ($house, $data, $image, $flockmanIds) {
            if ($image) {
                $this->deleteImage($house);
                $data['image_path'] = $this->storeImage($image);
            }

            $house->update($data);

            if ($flockmanIds !== null) {
                $this->syncFlockmen($house, $flockmanIds);
            }

            return $house->refresh()->load('flockmen');
        });
    }

    /**
     * Assign a flockman to poultry houses (source of truth for field access).
     * Growing batches in affected houses stay aligned for reminders/legacy pivots.
     *
     * @param  array<int, int|string>  $houseIds
     */
    public function syncAssignedHouses(User $user, array $houseIds): void
    {
        if ($user->role !== UserRole::Flockman) {
            $previousHouseIds = $user->assignedHouses()->pluck('poultry_houses.id')->all();
            $user->assignedHouses()->sync([]);
            $user->assignedBatches()->sync([]);
            $this->realignGrowingBatchesForHouses($previousHouseIds);

            return;
        }

        $validIds = PoultryHouse::query()
            ->notArchived()
            ->whereIn('id', $houseIds)
            ->pluck('id')
            ->all();

        $previousHouseIds = $user->assignedHouses()->pluck('poultry_houses.id')->all();
        $user->assignedHouses()->sync($validIds);

        $this->realignGrowingBatchesForHouses(array_values(array_unique([
            ...$previousHouseIds,
            ...$validIds,
        ])));
    }

    /**
     * @param  list<int>  $houseIds
     */
    private function realignGrowingBatchesForHouses(array $houseIds): void
    {
        if ($houseIds === []) {
            return;
        }

        $houses = PoultryHouse::query()
            ->with('flockmen')
            ->whereIn('id', $houseIds)
            ->get();

        foreach ($houses as $house) {
            $staffIds = $house->flockmen->modelKeys();
            $growingBatches = PoultryBatch::query()
                ->where('poultry_house_id', $house->id)
                ->where('status', BatchStatus::Growing)
                ->get();

            foreach ($growingBatches as $batch) {
                $batch->flockmen()->sync($staffIds);
            }
        }
    }

    /**
     * House staff is the source of truth. Growing batches in the house stay
     * aligned so notifications and legacy batch pivots remain consistent.
     *
     * @param  array<int, int|string>  $flockmanIds
     */
    public function syncFlockmen(PoultryHouse $house, array $flockmanIds): void
    {
        $validIds = User::query()
            ->where('role', UserRole::Flockman)
            ->where('is_active', true)
            ->whereIn('id', $flockmanIds)
            ->pluck('id')
            ->all();

        $house->flockmen()->sync($validIds);
        $this->realignGrowingBatchesForHouses([$house->id]);
    }

    public function archive(PoultryHouse $house): PoultryHouse
    {
        $house->update([
            'archived_at' => now(),
        ]);

        return $house->refresh();
    }

    public function restore(PoultryHouse $house): PoultryHouse
    {
        $house->update([
            'archived_at' => null,
        ]);

        return $house->refresh();
    }

    /**
     * Active (non-archived) house counts by operational display status.
     *
     * @return array{total: int, occupied: int, empty: int, maintenance: int}
     */
    public function summaryStats(): array
    {
        $houses = PoultryHouse::query()
            ->notArchived()
            ->with([
                'batches' => fn ($q) => $q->where('status', BatchStatus::Growing)->latest('arrival_date'),
            ])
            ->get();

        return [
            'total' => $houses->count(),
            'occupied' => $houses->filter(fn (PoultryHouse $house) => $house->displayStatus() === 'occupied')->count(),
            'empty' => $houses->filter(fn (PoultryHouse $house) => $house->displayStatus() === 'empty')->count(),
            'maintenance' => $houses->filter(fn (PoultryHouse $house) => $house->displayStatus() === 'maintenance')->count(),
        ];
    }

    private function storeImage(UploadedFile $image): string
    {
        return $image->store('poultry-houses', 'public');
    }

    private function deleteImage(PoultryHouse $house): void
    {
        if ($house->image_path && Storage::disk('public')->exists($house->image_path)) {
            Storage::disk('public')->delete($house->image_path);
        }
    }
}
