<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoImageFactory
{
    /**
     * Store a demo JPEG for a poultry house and return the public-disk relative path.
     */
    public static function storeHouseImage(string $houseName): string
    {
        $directory = 'poultry-houses';
        Storage::disk('public')->makeDirectory($directory);

        $filename = 'house_'.Str::uuid()->toString().'.jpg';
        $relativePath = $directory.'/'.$filename;
        $absolutePath = Storage::disk('public')->path($relativePath);

        self::writeJpeg($absolutePath, 960, 540, self::houseColors($houseName), $houseName, 'Riamel Poultry House');

        return $relativePath;
    }

    /**
     * Store a demo mortality evidence JPEG and return [path, mime, size].
     *
     * @return array{0: string, 1: string, 2: int}
     */
    public static function storeMortalityImage(string $batchCode, Carbon $date, int $index = 1): array
    {
        $directory = 'mortality/'.$date->format('Y/m');
        Storage::disk('public')->makeDirectory($directory);

        $filename = 'mortality_'.Str::uuid()->toString().'.jpg';
        $relativePath = $directory.'/'.$filename;
        $absolutePath = Storage::disk('public')->path($relativePath);

        $label = sprintf('Mortality evidence %s', $date->format('M j, Y'));
        $subtitle = sprintf('%s · Photo %d', $batchCode, $index);

        self::writeJpeg($absolutePath, 800, 600, [34, 85, 52], $label, $subtitle);

        return [$relativePath, 'image/jpeg', (int) Storage::disk('public')->size($relativePath)];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private static function writeJpeg(string $absolutePath, int $width, int $height, array $rgb, string $title, string $subtitle): void
    {
        if (! extension_loaded('gd')) {
            file_put_contents($absolutePath, self::minimalJpegBytes());

            return;
        }

        $image = imagecreatetruecolor($width, $height);
        [$r, $g, $b] = $rgb;
        $background = imagecolorallocate($image, $r, $g, $b);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);

        $accent = imagecolorallocate($image, min(255, $r + 40), min(255, $g + 40), min(255, $b + 20));
        imagefilledrectangle($image, 0, (int) ($height * 0.62), $width, $height, $accent);

        $white = imagecolorallocate($image, 255, 255, 255);
        $muted = imagecolorallocate($image, 235, 245, 238);

        imagestring($image, 5, 24, 24, self::truncate($title, 38), $white);
        imagestring($image, 4, 24, 56, self::truncate($subtitle, 44), $muted);
        imagestring($image, 3, 24, $height - 36, 'Riamel demo evidence — documentation only', $white);

        imagejpeg($image, $absolutePath, 82);
        imagedestroy($image);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function houseColors(string $houseName): array
    {
        $hash = crc32($houseName);

        return [
            40 + ($hash % 60),
            110 + (($hash >> 8) % 70),
            50 + (($hash >> 16) % 50),
        ];
    }

    private static function truncate(string $text, int $max): string
    {
        return strlen($text) > $max ? substr($text, 0, $max - 3).'...' : $text;
    }

    private static function minimalJpegBytes(): string
    {
        return base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a'.
            'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIy'.
            'MjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB'.
            '/8QAFQABAQAAAAAAAAAAAAAAAAAAAAn/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAA'.
            'AAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAB//2Q==',
            true,
        ) ?: '';
    }
}
