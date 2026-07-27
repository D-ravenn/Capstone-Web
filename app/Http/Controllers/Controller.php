<?php

namespace App\Http\Controllers;

use App\Models\FarmSetting;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve a safe page size from the request (API + web shared options).
     */
    protected function perPage(Request $request, int $default = 15): int
    {
        $sizes = FarmSetting::paginationSizeOptions();
        $preferred = (int) FarmSetting::getValue('default_pagination_size', $default);
        $fallback = in_array($preferred, $sizes, true) ? $preferred : $default;
        $size = $request->integer('per_page', $fallback);

        return in_array($size, $sizes, true) ? $size : $fallback;
    }
}
