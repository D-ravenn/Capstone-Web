@extends('layouts.admin')

@section('title', 'Weight Pricing — Riamel')

@section('content')
<div class="page-header">
    <h1>Weight-based pricing brackets</h1>
    <p class="page-subtitle">Used to estimate Vitarich harvest revenue by bird weight category.</p>
</div>

<form method="POST" action="{{ route('web.weight-pricing.update') }}" class="card">
    @csrf
    @method('PUT')
    <table class="data">
        <thead>
            <tr><th>Label</th><th>Min (kg)</th><th>Max (kg)</th><th>Price per kg (₱)</th></tr>
        </thead>
        <tbody>
            @foreach ($brackets as $i => $bracket)
                <tr>
                    <td>
                        <input type="hidden" name="brackets[{{ $i }}][id]" value="{{ $bracket->id }}">
                        <input type="text" name="brackets[{{ $i }}][label]" value="{{ old('brackets.'.$i.'.label', $bracket->label) }}" required style="width:100%;">
                    </td>
                    <td><input type="number" step="0.001" name="brackets[{{ $i }}][min_weight_kg]" value="{{ old('brackets.'.$i.'.min_weight_kg', $bracket->min_weight_kg) }}" required></td>
                    <td><input type="number" step="0.001" name="brackets[{{ $i }}][max_weight_kg]" value="{{ old('brackets.'.$i.'.max_weight_kg', $bracket->max_weight_kg) }}" placeholder="No max"></td>
                    <td><input type="number" step="0.01" name="brackets[{{ $i }}][price_per_kg]" value="{{ old('brackets.'.$i.'.price_per_kg', $bracket->price_per_kg) }}" required></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="form-actions" style="margin-top:1rem;">
        <button type="submit" class="btn btn-primary">Save pricing brackets</button>
    </div>
</form>
@endsection
