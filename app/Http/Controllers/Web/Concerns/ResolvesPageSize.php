<?php

namespace App\Http\Controllers\Web\Concerns;

use Illuminate\Http\Request;

trait ResolvesPageSize
{
    protected function perPage(Request $request, int $default = 30): int
    {
        $size = $request->integer('per_page', $default);

        return in_array($size, [15, 25, 50, 100], true) ? $size : $default;
    }
}
