@php
    use App\Support\ReportFormatter;

    $columns = $report['columns'] ?? [];
    $rows = collect($report['rows'] ?? []);
    $highlight = $report['row_highlight'] ?? [];
    $numericTypes = ['money', 'weight', 'percent', 'integer', 'population', 'quantity'];

    if ($columns === [] && $rows->isNotEmpty()) {
        $columns = collect(array_keys((array) $rows->first()))
            ->map(fn ($key) => ['key' => $key, 'label' => ReportFormatter::label($key), 'type' => 'text'])
            ->all();
    }

    $rowClass = function ($row) use ($highlight) {
        $get = fn ($k) => is_array($row) ? ($row[$k] ?? null) : ($row->{$k} ?? null);

        foreach (($highlight['critical'] ?? []) as $key => $expected) {
            if ((bool) $get($key) === (bool) $expected && $expected) {
                return 'row-critical';
            }
        }
        foreach (($highlight['critical_above'] ?? []) as $key => $limit) {
            if ($get($key) !== null && (float) $get($key) > $limit) {
                return 'row-critical';
            }
        }
        foreach (($highlight['critical_below'] ?? []) as $key => $limit) {
            if ($get($key) !== null && (float) $get($key) <= $limit) {
                return 'row-critical';
            }
        }
        foreach (($highlight['warning'] ?? []) as $key => $expected) {
            if ((bool) $get($key) === (bool) $expected && $expected) {
                return 'row-warning';
            }
        }
        foreach (($highlight['warning_above'] ?? []) as $key => $limit) {
            if ($get($key) !== null && (float) $get($key) > $limit) {
                return 'row-warning';
            }
        }
        foreach (($highlight['warning_below'] ?? []) as $key => $limit) {
            if ($get($key) !== null && (float) $get($key) <= $limit) {
                return 'row-warning';
            }
        }

        return '';
    };
@endphp

<section class="section">
    <h2 class="section-title">Detailed Records</h2>

    @if ($rows->isNotEmpty() && $columns !== [])
        <table class="data-table">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th style="width: {{ round(100 / max(1, count($columns)), 2) }}%;">{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="{{ $rowClass($row) }}">
                        @foreach ($columns as $column)
                            @php
                                $value = is_array($row) ? ($row[$column['key']] ?? null) : ($row->{$column['key']} ?? null);
                                $unit = is_array($row) ? ($row['unit'] ?? null) : ($row->unit ?? null);
                                $type = $column['type'] ?? 'text';
                                $isNum = in_array($type, $numericTypes, true);
                            @endphp
                            <td class="{{ $isNum ? 'num' : '' }}">
                                @if ($type === 'quantity' && $unit)
                                    {{ ReportFormatter::formatCell($value, 'quantity', $unit) }}
                                @else
                                    {{ ReportFormatter::formatCell($value, $type) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            @if (!empty($report['table_totals']))
                <tfoot>
                    <tr class="totals-row">
                        @foreach ($columns as $index => $column)
                            @php $total = $report['table_totals'][$column['key']] ?? null; @endphp
                            <td class="{{ $total ? 'num' : '' }}">
                                @if ($index === 0)
                                    <strong>Totals</strong>
                                @elseif ($total)
                                    <strong>{{ ReportFormatter::formatCell($total['value'], $total['type']) }}</strong>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    @else
        <div class="empty-state">No records found for the selected filters.</div>
    @endif
</section>
