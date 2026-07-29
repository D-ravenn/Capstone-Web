<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DiseaseDetectionImageService
{
    public const MAX_UPLOAD_BYTES = 2_097_152; // 2 MB

    public const MAX_WIDTH = 1920;

    public const MAX_HEIGHT = 1080;

    public const JPEG_QUALITY = 80;

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    ];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @return array{relativePath: string, mimeType: string, fileSize: int, originalName: ?string}
     */
    public function store(UploadedFile $file): array
    {
        $this->assertValidUpload($file);

        [$relativePath, $mimeType, $fileSize] = $this->optimizeAndStore($file);

        return [
            'relativePath' => $relativePath,
            'mimeType' => $mimeType,
            'fileSize' => $fileSize,
            'originalName' => $this->sanitizeOriginalName($file->getClientOriginalName()),
        ];
    }

    public function delete(string $relativePath): void
    {
        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    public function optimizeAndStore(UploadedFile $file): array
    {
        $directory = 'disease-detection/'.now()->format('Y/m');
        Storage::disk('public')->makeDirectory($directory);

        $extension = $this->resolveExtension($file);
        $filename = 'screening_'.Str::uuid()->toString().'.'.$extension;
        $relativePath = $directory.'/'.$filename;
        $absolutePath = Storage::disk('public')->path($relativePath);

        if (! extension_loaded('gd')) {
            $storedPath = $file->storeAs($directory, $filename, 'public');

            return [
                $storedPath,
                $file->getMimeType() ?? 'image/jpeg',
                (int) Storage::disk('public')->size($storedPath),
            ];
        }

        $sourcePath = $file->getRealPath() ?: $file->getPathname();
        $imageInfo = @getimagesize($sourcePath);
        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => ['The uploaded file is not a valid image.'],
            ]);
        }

        [$width, $height, $type] = $imageInfo;
        $source = $this->createImageResource($sourcePath, $type);
        if ($source === null) {
            throw ValidationException::withMessages([
                'image' => ['The uploaded image could not be processed.'],
            ]);
        }

        [$targetWidth, $targetHeight] = $this->scaledDimensions($width, $height);
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        $mimeType = match ($extension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        $saved = match ($extension) {
            'png' => imagepng($canvas, $absolutePath, 6),
            'webp' => function_exists('imagewebp')
                ? imagewebp($canvas, $absolutePath, self::JPEG_QUALITY)
                : imagejpeg($canvas, $absolutePath, self::JPEG_QUALITY),
            default => imagejpeg($canvas, $absolutePath, self::JPEG_QUALITY),
        };

        imagedestroy($canvas);

        if (! $saved) {
            throw ValidationException::withMessages([
                'image' => ['Failed to store the optimized image.'],
            ]);
        }

        if ($extension === 'webp' && ! function_exists('imagewebp')) {
            $mimeType = 'image/jpeg';
        }

        return [$relativePath, $mimeType, (int) Storage::disk('public')->size($relativePath)];
    }

    private function assertValidUpload(UploadedFile $file): void
    {
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            throw ValidationException::withMessages([
                'image' => ['The image must be 2 MB or smaller.'],
            ]);
        }

        $mime = strtolower((string) $file->getMimeType());
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($mime, self::ALLOWED_MIMES, true) || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'image' => ['Only JPG, JPEG, PNG, and WebP images are allowed.'],
            ]);
        }
    }

    private function sanitizeOriginalName(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        $basename = basename(str_replace(['\\', '/'], '', $name));

        return Str::limit($basename, 200, '');
    }

    private function resolveExtension(UploadedFile $file): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        return match ($extension) {
            'png' => 'png',
            'webp' => function_exists('imagewebp') ? 'webp' : 'jpg',
            default => 'jpg',
        };
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function scaledDimensions(int $width, int $height): array
    {
        if ($width <= self::MAX_WIDTH && $height <= self::MAX_HEIGHT) {
            return [$width, $height];
        }

        $ratio = min(self::MAX_WIDTH / $width, self::MAX_HEIGHT / $height);

        return [
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
        ];
    }

    private function createImageResource(string $path, int $type): ?\GdImage
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path) ?: null,
            IMAGETYPE_PNG => @imagecreatefrompng($path) ?: null,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp')
                ? (@imagecreatefromwebp($path) ?: null)
                : null,
            default => null,
        };
    }
}
