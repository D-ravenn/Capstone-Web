@if (!empty($report['charts']))
<section class="section">
    <h2 class="section-title">Charts &amp; Analytics</h2>

    @foreach (array_chunk($report['charts'], 2) as $chartRow)
        <table class="charts-row">
            <tr>
                @foreach ($chartRow as $chart)
                    <td>
                        @include('reports.partials.chart', ['chart' => $chart])
                    </td>
                @endforeach
                @if (count($chartRow) === 1)
                    <td></td>
                @endif
            </tr>
        </table>
    @endforeach
</section>
@endif
