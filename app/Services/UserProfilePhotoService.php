<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserProfilePhotoService
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    ];

    private const MAX_BYTES = 2_097_152;

    public function store(User $user, UploadedFile $file): string
    {
        $this->assertValidUpload($file);

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $directory = 'profile-photos/'.$user->id;
        Storage::disk('public')->makeDirectory($directory);

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $relativePath = $directory.'/'.$filename;

        $file->storeAs($directory, $filename, 'public');

        return $relativePath;
    }

    public function delete(User $user): void
    {
        if (! $user->profile_photo_path) {
            return;
        }

        Storage::disk('public')->delete($user->profile_photo_path);
    }

    private function assertValidUpload(UploadedFile $file): void
    {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'profile_photo' => ['Profile photo must be a JPEG, PNG, or WebP image.'],
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'profile_photo' => ['Profile photo must be 2 MB or smaller.'],
            ]);
        }
    }
}
