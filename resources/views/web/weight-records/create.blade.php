@extends('layouts.admin')

@section('title', 'Record Weight — '.$batch->batch_code)

@section('content')
<div class="page-header">
    <div>
        <h1>Record bird weight</h1>
        <p class="page-subtitle">{{ $batch->batch_code }} · {{ $batch->poultryHouse?->name }}</p>
    </div>
</div>

<form method="POST" action="{{ route('web.poultry-batches.weights.store', $batch) }}" class="form-page form-stack" data-loading data-guard-unsaved data-loading-label="Saving weight…">
    @csrf
    <x-form.section title="Weight record">
        <div class="form-row">
            <x-form.field label="Record date" name="record_date" type="date" :value="old('record_date', now()->toDateString())" required />
            <x-form.field label="Average weight per bird (kg)" name="avg_weight_kg" type="number" step="0.001" min="0.1" required />
        </div>
        <x-form.field label="Birds weighed (optional)" name="birds_weighed" type="number" min="1" :value="old('birds_weighed', $batch->current_population)" help="Defaults to current population if left blank." />
        <x-form.field label="Remarks" name="remarks" type="textarea" :value="old('remarks')" />
    </x-form.section>
    <div class="form-actions-bar">
        <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Save weight record</button>
    </div>
</form>

@if ($recentWeights->isNotEmpty())
<div class="card" style="margin-top:1.25rem;">
    <h2>Recent weight history</h2>
    <table class="data">
        <thead><tr><th>Date</th><th>Avg (kg)</th><th>Category</th><th>Est. total (kg)</th></tr></thead>
        <tbody>
            @foreach ($recentWeights as $w)
                <tr>
                    <td>{{ $w->record_date?->format('M j, Y') }}</td>
                    <td>{{ number_format($w->avg_weight_kg, 3) }}</td>
                    <td>{{ $w->weight_category }}</td>
                    <td>{{ number_format($w->estimated_total_kg ?? 0, 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
