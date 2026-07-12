@if (!empty($report['insights']))
<section class="section">
    <h2 class="section-title">Insights</h2>
    <ul class="insights-list">
        @foreach ($report['insights'] as $insight)
            <li>{{ $insight }}</li>
        @endforeach
    </ul>
</section>
@endif
