<?php

namespace App\Services;

use App\Models\Visitor;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VisitorSignatureService
{
    public const DISK = 'public';

    public const DIRECTORY = 'visitor-signatures';

    /**
     * Persist a data-URL PNG/JPEG signature and return the storage path.
     */
    public function storeFromDataUrl(string $dataUrl): string
    {
        if (! preg_match('/^data:image\/(png|jpe?g);base64,(.+)$/i', $dataUrl, $matches)) {
            throw ValidationException::withMessages([
                'signature' => ['Upload a valid signature image.'],
            ]);
        }

        $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) < 64) {
            throw ValidationException::withMessages([
                'signature' => ['Signature is empty or invalid. Please sign again.'],
            ]);
        }

        if (strlen($binary) > 512 * 1024) {
            throw ValidationException::withMessages([
                'signature' => ['Signature image is too large. Please clear and try again.'],
            ]);
        }

        $path = self::DIRECTORY.'/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    public function url(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }

        return asset('storage/'.$path);
    }

    public function viewUrl(Visitor $visitor): ?string
    {
        if (! is_string($visitor->signature_path) || $visitor->signature_path === '') {
            return null;
        }

        if (! Storage::disk(self::DISK)->exists($visitor->signature_path)) {
            return null;
        }

        return route('web.visitors.signature', $visitor);
    }

    public function delete(?string $path): void
    {
        if (! is_string($path) || $path === '') {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }
}
