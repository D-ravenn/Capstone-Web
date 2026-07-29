@extends('layouts.admin')

@section('title', 'Health Screening — Riamel')

@section('content')
<div class="page-shell">
    <x-page.header
        title="Health screening"
        subtitle="Upload a photo for AI-assisted screening. Results are advisory indications only — not a veterinary diagnosis."
    >
        <x-slot:actions>
            <a href="{{ route('web.disease-detection.create') }}" class="btn btn-primary">
                <x-icon.plus />
                New screening
            </a>
        </x-slot:actions>
    </x-page.header>

    <p class="vitarich-banner" role="note">
        {{ \App\Models\DiseaseDetection::DISCLAIMER }}
    </p>

    <div class="card">
        <div class="list-filter-row">
            <form method="GET" class="filters filters--inline">
                <input type="hidden" name="per_page" value="{{ request('per_page', $detections->perPage()) }}">
                <div class="field">
                    <label for="dd-house">House</label>
                    <select id="dd-house" name="house_id" class="form-control">
                        <option value="">All houses</option>
                        @foreach ($houses as $house)
                            <option value="{{ $house->id }}" @selected((string)($filters['house_id'] ?? '') === (string)$house->id)>{{ $house->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dd-batch">Batch</label>
                    <select id="dd-batch" name="batch_id" class="form-control">
                        <option value="">All batches</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" @selected((string)($filters['batch_id'] ?? '') === (string)$batch->id)>{{ $batch->batch_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dd-label">Indication</label>
                    <select id="dd-label" name="label" class="form-control">
                        <option value="">All</option>
                        @foreach ($labels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['label'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dd-status">Status</label>
                    <select id="dd-status" name="status" class="form-control">
                        <option value="">All</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dd-from">From</label>
                    <input type="date" id="dd-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div class="field">
                    <label for="dd-to">To</label>
                    <input type="date" id="dd-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Apply filters</button>
            </form>

            @if ($detections->total() > 0)
                @include('partials.per-page-select', ['paginator' => $detections])
            @endif
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <x-table.row-number-header />
                        <th>Photo</th>
                        <th>Date</th>
                        <th>House / Batch</th>
                        <th>Indication</th>
                        <th>Confidence</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($detections as $detection)
                        @php
                            $statusValue = $detection->status?->value ?? (string) $detection->status;
                            $indicationClass = match ($detection->predicted_label) {
                                'healthy' => 'badge-success',
                                'cocci', 'ncd', 'salmo' => 'badge-warning',
                                default => 'badge-muted',
                            };
                        @endphp
                        <tr>
                            <x-table.row-number :paginator="$detections" :loop="$loop" />
                            <td>
                                <img
                                    src="{{ $detection->url() }}"
                                    alt=""
                                    class="disease-table-thumb"
                                    width="48"
                                    height="48"
                                >
                            </td>
                            <td>{{ $detection->created_at?->format('M j, Y g:i A') }}</td>
                            <td>
                                {{ $detection->house?->name ?? '—' }}
                                @if ($detection->batch)
                                    <br><span class="muted">{{ $detection->batch->batch_code }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($detection->predicted_label)
                                    <span class="badge {{ $indicationClass }}">{{ $detection->displayLabel() }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $detection->confidence !== null ? number_format((float) $detection->confidence, 1).'%' : '—' }}</td>
                            <td>
                                @if ($statusValue === 'completed')
                                    <span class="badge badge-success">Completed</span>
                                @elseif ($statusValue === 'failed')
                                    <span class="badge badge-warning">Failed</span>
                                @else
                                    <span class="badge badge-muted">Pending</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('web.disease-detection.show', $detection) }}" class="btn btn-outline btn-sm">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="8"
                            title="No screenings yet"
                            message="Upload a photo of droppings or a bird for an advisory health indication."
                        >
                            <x-slot:action>
                                <a href="{{ route('web.disease-detection.create') }}" class="btn btn-primary btn-sm">
                                    <x-icon.plus />
                                    New screening
                                </a>
                            </x-slot:action>
                        </x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $detections->links() }}
    </div>
</div>
@endsection
