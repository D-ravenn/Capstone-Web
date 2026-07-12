<?php

namespace App\Services;

use App\Models\PoultryHouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PoultryHouseService
{
    public function create(array $data, ?UploadedFile $image = null): PoultryHouse
    {
        if ($image) {
            $data['image_path'] = $this->storeImage($image);
        }

        return PoultryHouse::create($data);
    }

    public function update(PoultryHouse $house, array $data, ?UploadedFile $image = null): PoultryHouse
    {
        if ($image) {
            $this->deleteImage($house);
            $data['image_path'] = $this->storeImage($image);
        }

        $house->update($data);

        return $house->refresh();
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
