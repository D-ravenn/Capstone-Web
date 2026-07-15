@extends('layouts.admin')

@section('title', 'Search — Riamel')

@section('content')
<div class="page-shell">
    <div class="page-header">
        <div>
            <h1>Search Riamel</h1>
            <p class="page-subtitle">Find houses, batches, inventory, records, and more inside the system.</p>
        </div>
    </div>

    @if ($searchError)
        <p class="field-error">{{ $searchError }}</p>
    @endif

    @if ($query !== '')
        @if ($total > 0)
            <p class="page-subtitle" style="margin: 0 0 1rem;">{{ $total }} result{{ $total === 1 ? '' : 's' }} for “{{ $query }}”</p>

            @foreach ($groups as $group)
                <section class="search-result-group">
                    <h2 class="search-result-group__title">{{ $group['label'] }}</h2>
                    <div class="search-result-list">
                        @foreach ($group['results'] as $result)
                            @if (! empty($result['url']))
                                <a href="{{ $result['url'] }}" class="search-result-card">
                                    <div>
                                        <strong>{{ $result['title'] }}</strong>
                                        @if (! empty($result['subtitle']))
                                            <p>{{ $result['subtitle'] }}</p>
                                        @endif
                                    </div>
                                    @if (! empty($result['status_label']))
                                        <span class="badge badge-info">{{ $result['status_label'] }}</span>
                                    @endif
                                </a>
                            @else
                                <div class="search-result-card search-result-card--static">
                                    <div>
                                        <strong>{{ $result['title'] }}</strong>
                                        @if (! empty($result['subtitle']))
                                            <p>{{ $result['subtitle'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        @else
            <div class="empty-state">
                <p>{{ $message ?? 'No matching system records found.' }}</p>
            </div>
        @endif
    @endif
</div>
@endsection
