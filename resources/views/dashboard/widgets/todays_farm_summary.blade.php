@php
    $today = $summary['todays_farm_summary'] ?? [];
    $mortality = (int) ($today['mortality_birds'] ?? 0);
    $medicine = (int) ($today['medicine_records'] ?? 0);
    $visitors = (int) ($today['visitors_checked_in'] ?? 0);
    $alerts = (int) ($today['inventory_alerts'] ?? 0);
@endphp

<ul class="farm-summary-list" aria-label="Today's farm summary">
    <li class="farm-summary-list__item">
        <span class="farm-summary-list__label">Mortality recorded</span>
        <strong class="farm-summary-list__value">{{ number_format($mortality) }} {{ $mortality === 1 ? 'bird' : 'birds' }}</strong>
    </li>
    <li class="farm-summary-list__item">
        <span class="farm-summary-list__label">Feed consumed</span>
        <strong class="farm-summary-list__value">{{ number_format($today['feed_consumed'] ?? 0, 1) }} {{ $today['feed_unit'] ?? 'kg' }}</strong>
    </li>
    <li class="farm-summary-list__item">
        <span class="farm-summary-list__label">Medicine administered</span>
        <strong class="farm-summary-list__value">{{ number_format($medicine) }} {{ $medicine === 1 ? 'record' : 'records' }}</strong>
    </li>
    @unless ($user->isFlockman())
        <li class="farm-summary-list__item">
            <span class="farm-summary-list__label">Visitors checked in</span>
            <strong class="farm-summary-list__value">{{ number_format($visitors) }}</strong>
        </li>
        <li class="farm-summary-list__item">
            <span class="farm-summary-list__label">Inventory alerts</span>
            <strong class="farm-summary-list__value {{ $alerts > 0 ? 'farm-summary-list__value--alert' : '' }}">{{ number_format($alerts) }}</strong>
        </li>
    @endunless
</ul>
