@php $health = $summary['farm_health'] ?? []; @endphp
<div class="farm-health-grid">
    <div class="farm-health-item">
        <span class="farm-health-label">Mortality risk</span>
        <strong class="farm-health-value farm-health-value--{{ $health['mortality_risk_key'] ?? 'low' }}">{{ $health['mortality_risk'] ?? 'Low' }}</strong>
    </div>
    <div class="farm-health-item">
        <span class="farm-health-label">Trend</span>
        <strong class="farm-health-value">{{ $health['trend'] ?? 'Stable' }}</strong>
    </div>
    <div class="farm-health-item">
        <span class="farm-health-label">Last 7 days deaths</span>
        <strong class="farm-health-value">{{ $health['last_7_days_deaths'] ?? 0 }}</strong>
    </div>
</div>
<div class="farm-health-advisory">
    <span class="farm-health-label">AI advisory</span>
    <p>{{ $health['ai_advisory'] ?? 'Mortality levels are stable. Maintain routine monitoring.' }}</p>
    @if (!empty($health['latest_analysis_record_id']))
        <a href="{{ route('web.mortality.show', $health['latest_analysis_record_id']) }}" class="btn btn-outline btn-sm">View latest analysis</a>
    @else
        <a href="{{ route('web.mortality.analysis-hub') }}" class="btn btn-outline btn-sm">Open AI advisory</a>
    @endif
</div>
<p class="muted farm-health-disclaimer">Advisory only — not a veterinary diagnosis.</p>
