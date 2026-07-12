@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'form-section']) }}>
    <h3>{{ $title }}</h3>
    @if ($description)
        <p class="help-text" style="margin-top:-0.5rem;margin-bottom:1rem;">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
