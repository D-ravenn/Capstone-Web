@if (!empty($report['summary_cards']))
<section class="section">
    <h2 class="section-title">Executive Summary</h2>
    @foreach (array_chunk($report['summary_cards'], 4) as $chunk)
        <table class="summary-cards" style="margin-bottom: 8px;">
            <tr>
                @foreach ($chunk as $card)
                    <td class="summary-card {{ !empty($card['status']) ? 'status-'.$card['status'] : '' }}">
                        <div class="label">{{ $card['label'] }}</div>
                        <div class="value">{{ $card['value'] }}</div>
                        @if (!empty($card['status']))
                            <span class="status-badge {{ $card['status'] }}">{{ ucfirst($card['status']) }}</span>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endforeach
</section>
@endif
