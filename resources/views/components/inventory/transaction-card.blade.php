@props(['transaction', 'unit'])

@php
    $isIn = $transaction->type->value === 'stock_in';
    $formatQty = static function (float $value): string {
        if (fmod($value, 1.0) === 0.0) {
            return number_format($value, 0);
        }

        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    };
    $qty = $formatQty((float) $transaction->quantity);
    $after = $formatQty((float) $transaction->stock_after);
    $sign = $isIn ? '+' : '-';
    $recordedAt = $transaction->created_at?->timezone(config('app.timezone'))->format('Y-m-d g:i A');
@endphp

<article {{ $attributes->class(['inv-tx-card']) }}>
    <div class="inv-tx-card__icon {{ $isIn ? 'inv-tx-card__icon--in' : 'inv-tx-card__icon--out' }}" aria-hidden="true">
        @if ($isIn)
            ↓
        @else
            ↑
        @endif
    </div>
    <div class="inv-tx-card__body">
        <div class="inv-tx-card__top">
            <h3 class="inv-tx-card__title">{{ $sign }}{{ $qty }} {{ $unit }}</h3>
            @if ($recordedAt)
                <time class="inv-tx-card__time" datetime="{{ $transaction->created_at?->toIso8601String() }}">
                    <x-icon.clock class="inv-tx-card__clock" />
                    {{ $recordedAt }}
                </time>
            @endif
        </div>
        <p class="inv-tx-card__subtitle">Balance after: {{ $after }} {{ $unit }}</p>
        <ul class="inv-tx-card__bullets">
            <li>{{ $transaction->type->label() }}</li>
            @if ($transaction->recorder?->name)
                <li>Recorded by {{ $transaction->recorder->name }}</li>
            @endif
            @if (filled($transaction->remarks))
                <li>{{ $transaction->remarks }}</li>
            @endif
        </ul>
    </div>
</article>
