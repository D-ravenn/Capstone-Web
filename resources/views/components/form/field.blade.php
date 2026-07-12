@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'placeholder' => '',
    'help' => null,
    'required' => false,
])

@php
    $inputId = $attributes->get('id', $name);
    $hasError = $errors->has($name);
@endphp

<div class="form-group">
    <label for="{{ $inputId }}" class="field-label">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            class="form-control textarea {{ $hasError ? 'is-invalid' : '' }}"
            @if($required) required @endif
            {{ $attributes->except(['id', 'class']) }}
        >{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select
            id="{{ $inputId }}"
            name="{{ $name }}"
            class="form-control {{ $hasError ? 'is-invalid' : '' }}"
            @if($required) required @endif
            {{ $attributes->except(['id', 'class']) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            class="form-control {{ $hasError ? 'is-invalid' : '' }}"
            @if($required) required @endif
            {{ $attributes->except(['id', 'class', 'type', 'value']) }}
        >
    @endif

    <span class="field-error">
        @error($name) {{ $message }} @enderror
    </span>

    @if ($help)
        <span class="help-text">{{ $help }}</span>
    @endif
</div>
