@props([
    'variant' => 'card', // card | compact | hero
])

@if (config('riamel.dev_quick_login'))
    @php
        $wrapClass = match ($variant) {
            'compact' => 'dev-quick-login dev-quick-login--compact',
            'hero' => 'dev-quick-login dev-quick-login--hero',
            default => 'dev-quick-login',
        };
    @endphp

    <div {{ $attributes->class([$wrapClass]) }} data-dev-quick-login>
        <p class="dev-quick-login__label">Development Quick Login</p>
        <div class="dev-quick-login__actions">
            <form method="POST" action="{{ route('dev.quick-login', 'manager') }}">
                @csrf
                <button type="submit" class="dev-quick-login__btn">Manager</button>
            </form>
            <form method="POST" action="{{ route('dev.quick-login', 'secretary') }}">
                @csrf
                <button type="submit" class="dev-quick-login__btn">Secretary</button>
            </form>
        </div>
    </div>

    <style>
        .dev-quick-login {
            margin-top: 1.25rem;
            padding: 0.9rem 1rem;
            border: 1px dashed #c4a035;
            border-radius: 12px;
            background: #fffbeb;
        }
        .dev-quick-login__label {
            margin: 0 0 0.65rem;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #9a6b00;
            text-align: center;
        }
        .dev-quick-login__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
        }
        .dev-quick-login__btn {
            appearance: none;
            border: 1px solid #c4a035;
            background: #fff;
            color: #7a5500;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.45rem 0.9rem;
            border-radius: 8px;
            cursor: pointer;
        }
        .dev-quick-login__btn:hover {
            background: #fff3cd;
        }
        .dev-quick-login--compact {
            margin: 0;
            padding: 0;
            border: none;
            background: transparent;
        }
        .dev-quick-login--compact .dev-quick-login__label {
            display: none;
        }
        .dev-quick-login--compact .dev-quick-login__btn {
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
        }
        .dev-quick-login--hero {
            margin-top: 1rem;
            max-width: 28rem;
        }
        .landing-nav-actions .dev-quick-login--compact {
            display: inline-flex;
        }
        @media (max-width: 900px) {
            .landing-nav-actions .dev-quick-login--compact {
                display: none;
            }
        }
    </style>
@endif
