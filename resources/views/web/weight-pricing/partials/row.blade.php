@php
    $minValue = \App\Models\WeightPricingBracket::formatKgValue((float) ($row['min_weight_kg'] ?? 1.5));
    $maxRaw = $row['max_weight_kg'] ?? 'single';
    $isOpen = $maxRaw === 'above';
    $isSingle = in_array($maxRaw, ['single', '', null], true);
    $maxValue = ($isOpen || $isSingle) ? '' : \App\Models\WeightPricingBracket::formatKgValue((float) $maxRaw);
    $rowClass = $isSingle ? ' is-single' : ($isOpen ? ' is-open' : '');
@endphp
<div class="weight-pricing__row{{ $rowClass }}">
    @if (! empty($row['id']))
        <input type="hidden" name="brackets[{{ $index }}][id]" value="{{ $row['id'] }}">
    @endif
    <input type="hidden" name="brackets[{{ $index }}][max_weight_kg]" value="{{ $isOpen ? 'above' : ($isSingle ? 'single' : $maxValue) }}" data-weight-max-submit>

    <div class="weight-pricing__range">
        <label class="weight-pricing__kg">
            <input type="number" step="0.001" min="0" list="weight-kg-suggestions" name="brackets[{{ $index }}][min_weight_kg]" value="{{ $minValue }}" data-weight-min required>
            <span>kg</span>
        </label>
        <span class="weight-pricing__dash" aria-hidden="true">—</span>
        <label class="weight-pricing__kg weight-pricing__max">
            <input type="number" step="0.001" min="0" list="weight-kg-suggestions" value="{{ $maxValue }}" data-weight-max>
            <span>kg</span>
        </label>
        <label class="weight-pricing__open">
            <input type="checkbox" data-weight-open @checked($isOpen)>
            and above
        </label>
        <button type="button" class="weight-pricing__expand" data-weight-expand>Add range</button>
    </div>

    <div class="weight-pricing__price">
        <span class="weight-pricing__currency">₱</span>
        <input type="number" step="0.01" min="0" name="brackets[{{ $index }}][price_per_kg]" value="{{ $row['price_per_kg'] ?? '' }}" required>
    </div>

    <button type="button" class="btn btn-outline weight-pricing__remove" data-weight-remove aria-label="Remove price">Remove</button>
</div>
