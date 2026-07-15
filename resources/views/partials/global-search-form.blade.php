@php
    $inputId = $inputId ?? 'global-search-q';
    $formClass = trim('global-search-form '.($formClass ?? ''));
    $value = $value ?? '';
@endphp

<form
    method="GET"
    action="{{ route('web.search.index') }}"
    class="{{ $formClass }}"
    role="search"
    data-global-search
    data-suggest-url="{{ route('web.search.suggest') }}"
    autocomplete="off"
>
    <label class="global-search-form__label" for="{{ $inputId }}">Search Riamel</label>
    <div class="global-search-form__combo">
        <div class="global-search-form__row">
            <input
                id="{{ $inputId }}"
                class="global-search-form__input"
                type="text"
                name="q"
                value="{{ $value }}"
                placeholder="Search houses, batches, records, inventory..."
                minlength="2"
                maxlength="100"
                required
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                inputmode="search"
                data-lpignore="true"
                data-1p-ignore="true"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
                aria-controls="{{ $inputId }}-suggestions"
                data-global-search-input
            >
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <ul
            id="{{ $inputId }}-suggestions"
            class="global-search-suggestions"
            role="listbox"
            hidden
            data-global-search-suggestions
        ></ul>
    </div>
</form>
