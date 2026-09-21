@extends('layouts.admin')

@section('title', 'Weight Pricing — Riamel')

@php
    $kgOptions = $kgOptions ?? [];
    $rows = old('brackets');
    if (! is_array($rows) || $rows === []) {
        $rows = $brackets->values()->map(fn ($bracket) => [
            'id' => $bracket->id,
            'min_weight_kg' => \App\Models\WeightPricingBracket::formatKgValue((float) $bracket->min_weight_kg),
            'max_weight_kg' => $bracket->maxMode(),
            'price_per_kg' => $bracket->price_per_kg,
        ])->all();
    }
@endphp

@section('content')
<x-page.header title="Weight categories">
    <x-slot:actions>
        <button type="submit" form="weight-pricing-form" class="btn btn-primary">Save pricing brackets</button>
    </x-slot:actions>
</x-page.header>

<form id="weight-pricing-form" method="POST" action="{{ route('web.weight-pricing.update') }}" class="card weight-pricing-card" data-guard-unsaved data-loading data-loading-label="Saving pricing…">
    @csrf
    @method('PUT')

    <p class="help-text weight-pricing__intro">Weight brackets label bird samples for monitoring. They are not used to calculate Vitarich revenue automatically.</p>

    <datalist id="weight-kg-suggestions">
        @foreach ($kgOptions as $kg)
            <option value="{{ $kg }}"></option>
        @endforeach
    </datalist>

    <div class="weight-pricing__cols">
        <span>Weight</span>
        <span>Price per kg (₱)</span>
    </div>

    <div id="weight-pricing-rows" class="weight-pricing__rows">
        @foreach ($rows as $i => $row)
            @include('web.weight-pricing.partials.row', [
                'index' => $i,
                'row' => $row,
            ])
        @endforeach
    </div>

    <button type="button" class="btn btn-outline" id="weight-pricing-add">Add price</button>
</form>

<template id="weight-pricing-row-template">
    @include('web.weight-pricing.partials.row', [
        'index' => '__INDEX__',
        'row' => [
            'id' => '',
            'min_weight_kg' => '1.5',
            'max_weight_kg' => 'single',
            'price_per_kg' => '',
        ],
    ])
</template>
@endsection

@push('scripts')
<script>
(() => {
    const rows = document.getElementById('weight-pricing-rows');
    const template = document.getElementById('weight-pricing-row-template');
    const addBtn = document.getElementById('weight-pricing-add');
    if (!rows || !template || !addBtn) return;

    const syncRow = (row) => {
        const max = row.querySelector('[data-weight-max]');
        const open = row.querySelector('[data-weight-open]');
        const submit = row.querySelector('[data-weight-max-submit]');
        const isOpen = Boolean(open?.checked);
        const isSingle = !isOpen && !max?.value;

        row.classList.toggle('is-single', isSingle);
        row.classList.toggle('is-open', isOpen);

        if (submit) {
            if (isOpen) {
                submit.value = 'above';
            } else if (isSingle) {
                submit.value = 'single';
            } else {
                submit.value = max.value;
            }
        }
    };

    const bindRow = (row) => {
        const max = row.querySelector('[data-weight-max]');
        const open = row.querySelector('[data-weight-open]');
        const expand = row.querySelector('[data-weight-expand]');
        const remove = row.querySelector('[data-weight-remove]');

        max?.addEventListener('input', () => {
            if (max.value && open) {
                open.checked = false;
            }
            syncRow(row);
        });
        open?.addEventListener('change', () => {
            if (open.checked && max) {
                max.value = '';
            }
            syncRow(row);
        });
        expand?.addEventListener('click', () => {
            if (open) {
                open.checked = false;
            }
            const min = row.querySelector('[data-weight-min]');
            const minVal = parseFloat(min?.value || '0');
            if (max) {
                max.value = String(Math.round((minVal + 0.5) * 1000) / 1000);
            }
            max?.focus();
            max?.select();
            syncRow(row);
        });
        remove?.addEventListener('click', () => {
            if (rows.querySelectorAll('.weight-pricing__row').length <= 1) {
                return;
            }
            row.remove();
        });
        syncRow(row);
    };

    rows.querySelectorAll('.weight-pricing__row').forEach(bindRow);

    addBtn.addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(Date.now()));
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const row = wrap.firstElementChild;
        rows.appendChild(row);
        bindRow(row);
        row.querySelector('[name$="[price_per_kg]"]')?.focus();
    });
})();
</script>
@endpush
