@extends('layouts.admin')

@section('title', 'Edit Batch — Riamel')

@section('content')
<div class="page-header">
    <h1>Edit {{ $batch->batch_code }}</h1>
    <a href="{{ route('web.poultry-batches.show', $batch) }}" class="btn btn-outline">Back</a>
</div>

<div class="form-page form-stack">
<div class="card">
    <form method="POST" action="{{ route('web.poultry-batches.update', $batch) }}">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div>
                <label for="poultry_house_id">Poultry house</label>
                <select id="poultry_house_id" name="poultry_house_id" required>
                    @foreach ($houses as $house)
                        <option value="{{ $house->id }}" @selected(old('poultry_house_id', $batch->poultry_house_id) == $house->id)>{{ $house->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="breed">Breed</label>
                <input id="breed" type="text" name="breed" value="{{ old('breed', $batch->breed) }}" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="supplier">Supplier</label>
                <input id="supplier" type="text" name="supplier" value="{{ old('supplier', $batch->supplier) }}">
            </div>
            <div>
                <label for="bird_count">Bird count</label>
                <input id="bird_count" type="number" name="bird_count" value="{{ old('bird_count', $batch->bird_count) }}" min="1" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="arrival_date">Arrival date</label>
                <input id="arrival_date" type="date" name="arrival_date" value="{{ old('arrival_date', $batch->arrival_date?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label for="expected_harvest_date">Expected harvest</label>
                <input id="expected_harvest_date" type="date" name="expected_harvest_date" value="{{ old('expected_harvest_date', $batch->expected_harvest_date?->format('Y-m-d')) }}">
            </div>
        </div>
        <label>Assign flockmen</label>
        @foreach ($flockmen as $flockman)
            <div class="form-check">
                <input type="checkbox" name="flockman_ids[]" value="{{ $flockman->id }}" id="fm{{ $flockman->id }}"
                    @checked(collect(old('flockman_ids', $batch->flockmen->pluck('id')->all()))->contains($flockman->id))>
                <label for="fm{{ $flockman->id }}">{{ $flockman->name }}</label>
            </div>
        @endforeach
        <label for="remarks">Remarks</label>
        <textarea id="remarks" name="remarks">{{ old('remarks', $batch->remarks) }}</textarea>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </form>
</div>
</div>
@endsection
