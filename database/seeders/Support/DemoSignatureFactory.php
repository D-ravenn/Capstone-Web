<?php

namespace Database\Seeders\Support;

use App\Services\VisitorSignatureService;
use Illuminate\Support\Facades\Storage;

class DemoSignatureFactory
{
    public static function store(string $key): string
    {
        $path = VisitorSignatureService::DIRECTORY.'/demo-'.strtolower(preg_replace('/[^a-z0-9]+/i', '-', $key)).'.png';
        Storage::disk(VisitorSignatureService::DISK)->put(
            $path,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLqJwAAAABJRU5ErkJggg==', true) ?: '',
        );

        return $path;
    }
}
