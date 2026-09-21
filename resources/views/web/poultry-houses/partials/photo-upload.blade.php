@props([
    'previewSrc' => null,
    'previewAlt' => 'Photo preview',
    'inputName' => 'image',
    'inputId' => 'image',
    'maxLabel' => 'JPEG, PNG, or WebP. Max 5 MB.',
    'ariaLabel' => 'Upload photo',
    'disabled' => false,
])

<div class="house-photo-upload" data-house-photo-upload>
    <input
        id="{{ $inputId }}"
        type="file"
        name="{{ $inputName }}"
        accept="image/jpeg,image/png,image/webp"
        class="house-photo-upload__input"
        data-file-input
        hidden
        @disabled($disabled)
    >
    <div
        class="house-photo-dropzone{{ $previewSrc ? ' has-preview' : '' }}{{ $disabled ? ' is-disabled' : '' }}"
        data-dropzone
        tabindex="{{ $disabled ? '-1' : '0' }}"
        role="button"
        aria-label="{{ $ariaLabel }}"
        @if ($disabled) aria-disabled="true" @endif
    >
        <img
            class="house-photo-dropzone__preview"
            src="{{ $previewSrc }}"
            alt="{{ $previewAlt }}"
            @unless ($previewSrc) hidden @endunless
        >
        <div class="house-photo-dropzone__empty" data-empty @if ($previewSrc) hidden @endif>
            <span class="house-photo-dropzone__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 16.5V19a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2.5"/>
                    <path d="M12 16V4"/>
                    <path d="m7 9 5-5 5 5"/>
                </svg>
            </span>
            <p class="house-photo-dropzone__title">Choose a file or drag &amp; drop it here</p>
            <p class="house-photo-dropzone__meta">{{ $maxLabel }}</p>
            <button type="button" class="btn btn-outline" data-browse @disabled($disabled)>Browse file</button>
        </div>
        <div class="house-photo-dropzone__overlay" data-overlay>
            Replace photo
        </div>
    </div>
</div>
