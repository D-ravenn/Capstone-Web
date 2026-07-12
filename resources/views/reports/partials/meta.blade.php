<section class="section">
    <h2 class="section-title">Report Information</h2>
    <table class="info-grid">
        @foreach ($report['filter_labels'] ?? [] as $item)
            <tr>
                <td class="label">{{ $item['label'] }}</td>
                <td>{{ $item['value'] }}</td>
            </tr>
        @endforeach
        <tr>
            <td class="label">Report type</td>
            <td>{{ $report['title'] }}</td>
        </tr>
        <tr>
            <td class="label">Data rows</td>
            <td>{{ count($report['rows'] ?? []) }}</td>
        </tr>
    </table>
</section>
