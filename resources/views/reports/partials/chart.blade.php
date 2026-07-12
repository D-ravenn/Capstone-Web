@php
    $type = $chart['type'] ?? 'bar';
    $width = 260;
    $height = 150;
    $labels = $chart['labels'] ?? [];
    $values = $chart['values'] ?? [];
    $segments = $chart['segments'] ?? [];
    $color = $chart['color'] ?? '#2e7d32';
@endphp

<div class="chart-box">
    <p class="chart-title">{{ $chart['title'] ?? 'Chart' }}</p>

    @if ($type === 'doughnut' && !empty($segments))
        @php
            $total = collect($segments)->sum('value') ?: 1;
            $cx = 70; $cy = 70; $r = 48; $ri = 28;
            $start = -90;
            $palette = $chart['colors'] ?? ['#2e7d32', '#66bb6a', '#ffa726', '#42a5f5'];
        @endphp
        <svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}">
            @foreach ($segments as $index => $segment)
                @php
                    $angle = ($segment['value'] / $total) * 360;
                    $end = $start + $angle;
                    $large = $angle > 180 ? 1 : 0;
                    $startRad = deg2rad($start);
                    $endRad = deg2rad($end);
                    $x1 = $cx + $r * cos($startRad);
                    $y1 = $cy + $r * sin($startRad);
                    $x2 = $cx + $r * cos($endRad);
                    $y2 = $cy + $r * sin($endRad);
                    $xi1 = $cx + $ri * cos($endRad);
                    $yi1 = $cy + $ri * sin($endRad);
                    $xi2 = $cx + $ri * cos($startRad);
                    $yi2 = $cy + $ri * sin($startRad);
                    $fill = $palette[$index % count($palette)];
                    $start = $end;
                @endphp
                <path d="M {{ $x1 }} {{ $y1 }} A {{ $r }} {{ $r }} 0 {{ $large }} 1 {{ $x2 }} {{ $y2 }} L {{ $xi1 }} {{ $yi1 }} A {{ $ri }} {{ $ri }} 0 {{ $large }} 0 {{ $xi2 }} {{ $yi2 }} Z"
                      fill="{{ $fill }}" stroke="#fff" stroke-width="1"/>
            @endforeach
            @foreach ($segments as $index => $segment)
                @php $fill = $palette[$index % count($palette)]; $pct = round(($segment['value'] / $total) * 100, 1); @endphp
                <text x="150" y="{{ 24 + ($index * 14) }}" font-size="8" fill="#374151">
                    <tspan fill="{{ $fill }}">■</tspan> {{ $segment['label'] }} ({{ $pct }}%)
                </text>
            @endforeach
        </svg>
    @elseif ($type === 'heatmap' && !empty($chart['cells']))
        @php
            $dates = $chart['dates'] ?? [];
            $houses = $chart['houses'] ?? [];
            $cellW = count($dates) > 0 ? 190 / count($dates) : 24;
            $cellH = count($houses) > 0 ? 105 / count($houses) : 18;
        @endphp
        <svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}">
            @foreach ($chart['cells'] as $cell)
                @php
                    $row = array_search($cell['house'], $houses, true);
                    $col = array_search($cell['date'], $dates, true);
                    $opacity = max(0.12, (float) $cell['intensity']);
                    $x = 62 + ($col * $cellW);
                    $y = 24 + ($row * $cellH);
                @endphp
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ max(8, $cellW - 2) }}" height="{{ max(8, $cellH - 2) }}"
                      fill="#c62828" fill-opacity="{{ $opacity }}" rx="2"/>
                <text x="{{ $x + (($cellW - 2) / 2) }}" y="{{ $y + (($cellH - 2) / 2) + 2 }}"
                      font-size="6" text-anchor="middle" fill="{{ $opacity > 0.55 ? '#ffffff' : '#7f1d1d' }}">{{ $cell['value'] }}</text>
            @endforeach
            @foreach ($houses as $i => $house)
                <text x="58" y="{{ 24 + ($i * $cellH) + ($cellH / 2) + 2 }}" font-size="6" text-anchor="end" fill="#4b5563">{{ $house }}</text>
            @endforeach
            @foreach ($dates as $i => $date)
                <text x="{{ 62 + ($i * $cellW) + ($cellW / 2) }}" y="18" font-size="5.5" text-anchor="middle" fill="#6b7280">{{ \App\Support\ReportFormatter::date($date) }}</text>
            @endforeach
        </svg>
    @elseif (in_array($type, ['bar', 'line'], true) && !empty($values))
        @php
            $max = max($values) ?: 1;
            $count = count($values);
            $padL = 28; $padB = 24; $padT = 8; $padR = 8;
            $chartW = $width - $padL - $padR;
            $chartH = $height - $padT - $padB;
            $step = $count > 0 ? $chartW / max($count, 1) : $chartW;
        @endphp
        <svg width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}">
            <line x1="{{ $padL }}" y1="{{ $padT }}" x2="{{ $padL }}" y2="{{ $height - $padB }}" stroke="#d1d5db" stroke-width="1"/>
            <line x1="{{ $padL }}" y1="{{ $height - $padB }}" x2="{{ $width - $padR }}" y2="{{ $height - $padB }}" stroke="#d1d5db" stroke-width="1"/>

            @if ($type === 'bar')
                @foreach ($values as $i => $value)
                    @php
                        $barW = max(8, $step * 0.55);
                        $barH = ($value / $max) * $chartH;
                        $x = $padL + ($i * $step) + (($step - $barW) / 2);
                        $y = $height - $padB - $barH;
                    @endphp
                    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $barW }}" height="{{ $barH }}" fill="{{ $color }}" rx="2"/>
                    @if (isset($labels[$i]))
                        <text x="{{ $x + ($barW / 2) }}" y="{{ $height - 6 }}" font-size="6" text-anchor="middle" fill="#6b7280">{{ $labels[$i] }}</text>
                    @endif
                @endforeach
            @else
                @php
                    $points = [];
                    foreach ($values as $i => $value) {
                        $x = $padL + ($i * ($count > 1 ? $chartW / ($count - 1) : 0));
                        $y = $height - $padB - (($value / $max) * $chartH);
                        $points[] = round($x, 1).','.round($y, 1);
                    }
                @endphp
                <polyline points="{{ implode(' ', $points) }}" fill="none" stroke="{{ $color }}" stroke-width="2"/>
                @foreach ($values as $i => $value)
                    @php
                        $x = $padL + ($i * ($count > 1 ? $chartW / ($count - 1) : 0));
                        $y = $height - $padB - (($value / $max) * $chartH);
                    @endphp
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="2.5" fill="{{ $color }}"/>
                    @if (isset($labels[$i]) && ($i === 0 || $i === count($values) - 1 || $i % max(1, (int) ceil(count($values) / 4)) === 0))
                        <text x="{{ $x }}" y="{{ $height - 6 }}" font-size="5.5" text-anchor="middle" fill="#6b7280">{{ $labels[$i] }}</text>
                    @endif
                @endforeach
            @endif
        </svg>
    @else
        <div class="empty-state" style="padding:10px;">Insufficient data for chart.</div>
    @endif
</div>
