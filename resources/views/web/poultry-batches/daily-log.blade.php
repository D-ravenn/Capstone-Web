@extends('layouts.admin')

@section('title', $batch->batch_code.' Daily Log — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        :title="$batch->batch_code.' — Daily logbook'"
        subtitle="Same layout as the farm notebook: date, day, feeds, cumulative feed, AM/PM mortality, and running totals."
    >
        <x-slot:actions>
            <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Back to batch</a>
            <a href="{{ route('web.feed-records.create', ['poultry_batch_id' => $batch->id]) }}" class="btn btn-outline btn-sm">
                <x-icon.plus />
                Record feed
            </a>
            <a href="{{ route('web.mortality.create', ['poultry_batch_id' => $batch->id]) }}" class="btn btn-outline btn-sm">
                <x-icon.plus />
                Record mortality
            </a>
            <a href="{{ route('web.medicine-records.create', ['poultry_batch_id' => $batch->id]) }}" class="btn btn-primary btn-sm">
                <x-icon.plus />
                Record medicine
            </a>
        </x-slot:actions>
    </x-page.header>

    @if ($today_schedule)
        <div class="card daily-log-schedule" style="margin-bottom:1rem;">
            <h2 style="margin:0 0 0.35rem;font-size:1rem;">Today's medication program — Day {{ $today_schedule['age_day'] }}</h2>
            <p class="muted" style="margin:0 0 0.75rem;">{{ $today_schedule['program_name'] }} · Population {{ number_format($today_schedule['population']) }}</p>
            @if ($today_schedule['vaccination'])
                <p><span class="badge badge-warning">Vaccination today: {{ $today_schedule['vaccination'] }}</span></p>
            @endif
            <div class="daily-log-schedule__grid">
                @foreach ($today_schedule['slots'] as $slot)
                    <div class="daily-log-schedule__slot">
                        <strong>{{ $slot['label'] }}</strong>
                        <span class="muted">{{ $slot['window'] }}</span>
                        <p style="margin:0.35rem 0 0;">{{ $slot['substance'] }}</p>
                        @if ($slot['dose_mll'] > 0)
                            <p class="muted" style="margin:0.15rem 0 0;font-size:0.85rem;">
                                {{ $slot['dose_mll'] }} mL/L
                                @if ($slot['water_liters'])
                                    · {{ number_format($slot['water_liters']) }} L water
                                @endif
                                @if ($slot['total_ml'])
                                    · {{ number_format($slot['total_ml'], 1) }} mL total
                                @endif
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="muted" style="margin:0.75rem 0 0;font-size:0.8rem;">{{ $today_schedule['notes'] }}</p>
        </div>
    @endif

    <div class="card">
        <div class="table-wrap">
            <table class="data data--compact daily-log-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Feeds</th>
                        <th>Cum</th>
                        <th colspan="2">Patay (Mortality)</th>
                        <th>Cum</th>
                        <th>Cum total</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th>AM</th>
                        <th>PM</th>
                        <th>Daily</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="{{ $row['is_today'] ? 'daily-log-table__today' : '' }}">
                            <td>{{ $row['date_label'] }}</td>
                            <td>{{ $row['day'] }}</td>
                            <td>{{ $row['feed'] !== null ? number_format($row['feed'], 0) : '—' }}</td>
                            <td>{{ $row['cumulative_feed'] !== null ? number_format($row['cumulative_feed'], 0) : '—' }}</td>
                            <td>{{ $row['deaths_am'] ?? '—' }}</td>
                            <td>{{ $row['deaths_pm'] ?? '—' }}</td>
                            <td>{{ $row['deaths_daily'] ?? '—' }}</td>
                            <td>{{ $row['cumulative_mortality'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted">No logbook days yet for this batch.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (($totals['feed'] ?? 0) > 0 || ($totals['mortality'] ?? 0) > 0)
                    <tfoot>
                        <tr>
                            <td colspan="2"><strong>Totals</strong></td>
                            <td colspan="2"><strong>Feed: {{ number_format($totals['feed'], 0) }}</strong></td>
                            <td colspan="4"><strong>Mortality: {{ number_format($totals['mortality']) }}</strong></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
