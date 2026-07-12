<?php

namespace App\Http\Controllers\Web\Concerns;

use App\Models\FarmSetting;
use Illuminate\Http\Request;

trait ResolvesPageSize
{
    protected function perPage(Request $request, int $default = 30): int
    {
        $preferred = (int) FarmSetting::getValue('default_pagination_size', $default);
        $fallback = in_array($preferred, FarmSetting::paginationSizeOptions(), true) ? $preferred : $default;
        $size = $request->integer('per_page', $fallback);

        return in_array($size, FarmSetting::paginationSizeOptions(), true) ? $size : $fallback;
    }
}
