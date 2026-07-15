@extends('layouts.admin')

@section('title', 'AI Mortality Analysis — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="AI mortality analysis"
        subtitle="Advisory risk trends from historical mortality and environmental observations. Not a veterinary diagnosis."
    >
        <x-slot:actions>
            <a href="{{ route('web.mortality.index') }}" class="btn btn-outline">All mortality records</a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner">
        AI-assisted analytics uses operational records only. Mortality photographs are excluded from analysis. Final decisions remain with farm personnel.
    </p>

    <div class="card">
        <div class="list-filter-row list-filter-row--end">
            @if ($records->total() > 0)
                @include('partials.per-page-select', ['paginator' => $records])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>Date</th>
                        <th>Batch</th>
                        <th>Deaths</th>
                        <th>Cause</th>
                        <th>Risk</th>
                        <th>Trend</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <x-table.row-number :paginator="$records" :loop="$loop" />
                            <td>{{ $record->record_date?->format('M j, Y') }}</td>
                            <td>{{ $record->batch?->batch_code }}</td>
                            <td>{{ $record->death_count }}</td>
                            <td class="cell-truncate">{{ $record->cause ?: '—' }}</td>
                            <td>
                                @if ($record->analysis)
                                    <span class="badge badge-warning">{{ strtoupper($record->analysis->risk_level) }}</span>
                                @else
                                    <span class="badge badge-muted">Not analyzed</span>
                                @endif
                            </td>
                            <td>{{ $record->analysis?->trend_indicator ?? '—' }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('web.mortality.show', $record) }}" class="btn btn-outline btn-sm">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="8"
                            title="No mortality records available"
                            message="Record mortality incidents to enable advisory trend analysis."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.mortality.create') }}" class="btn btn-primary btn-sm">
                                    <x-icon.plus />
                                    Record mortality
                                </a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
