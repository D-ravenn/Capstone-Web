@props([
    'paginator',
    'loop',
])

@php
    $start = method_exists($paginator, 'firstItem') ? $paginator->firstItem() : null;
    $number = $start !== null ? $start + $loop->index : $loop->iteration;
@endphp

<td {{ $attributes->merge(['class' => 'col-num']) }}>{{ $number }}</td>
