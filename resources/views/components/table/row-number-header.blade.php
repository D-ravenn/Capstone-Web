@props([
    'label' => '#',
])

<th {{ $attributes->merge(['class' => 'col-num', 'scope' => 'col']) }}>{{ $label }}</th>
