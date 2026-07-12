@if (!empty($report['sections']))
    @foreach ($report['sections'] as $section)
        <section class="section">
            <h2 class="section-title">{{ $section['title'] }}</h2>
            @if (($section['type'] ?? 'text') === 'text')
                <ul class="section-list">
                    @foreach ($section['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @elseif (($section['type'] ?? '') === 'scorecard')
                <div class="scorecard-status">
                    Performance:
                    <span class="performance-badge {{ strtolower(str_replace(' ', '-', $section['status'] ?? 'average')) }}">
                        {{ $section['status'] ?? 'Average' }}
                    </span>
                </div>
                @foreach ($section['metrics'] as $group => $metrics)
                    <h3 class="scorecard-group-title">{{ $group }}</h3>
                    <table class="scorecard-grid">
                        <tr>
                            @foreach ($metrics as $label => $value)
                                <td>
                                    <span class="scorecard-label">{{ $label }}</span>
                                    <strong>{{ $value }}</strong>
                                </td>
                            @endforeach
                        </tr>
                    </table>
                @endforeach
            @endif
        </section>
    @endforeach
@endif
