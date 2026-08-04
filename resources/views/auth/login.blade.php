@extends('layouts.app')

@section('title', 'Login — Riamel Poultry Farm')

@section('content')
<div class="auth-split">
    <aside class="auth-split-left">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="rgba(255,255,255,0.15)" style="margin-bottom:1.5rem;">
            <path d="M12 3L4 9v12h16V9l-8-6zm0 2.2L18 10v9H6v-9l6-4.8z"/>
        </svg>
        <h1>Riamel Poultry Farm</h1>
        <p class="tagline">Helping poultry farms manage operations efficiently.</p>
        <p class="desc">
            Sign in to monitor batches, inventory, mortality, environmental data, visitors, and farm reports.
            Built for managers and secretaries who need clarity and control.
        </p>
        <svg viewBox="0 0 320 200" style="max-width:280px;margin-top:2rem;opacity:0.9" aria-hidden="true">
            <rect x="40" y="90" width="240" height="90" rx="6" fill="rgba(255,255,255,0.12)"/>
            <path d="M80 90 L160 35 L240 90 Z" fill="rgba(255,255,255,0.2)"/>
            <rect x="110" y="115" width="45" height="40" rx="3" fill="rgba(255,255,255,0.25)"/>
            <rect x="165" y="115" width="45" height="40" rx="3" fill="rgba(255,255,255,0.25)"/>
        </svg>
    </aside>

    <div class="auth-split-right">
        <div class="auth-form-card">
            <h2>Sign in</h2>
            <p class="subtitle">Manager &amp; Secretary access</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Sign in failed</strong>
                    <p style="margin:0.35rem 0 0;">{{ $errors->first() }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" data-loading data-loading-label="Logging in…">
                @csrf

                <x-form.field label="Email address" name="email" type="email" placeholder="manager@riamelfarm.com" :value="old('email')" required autocomplete="username" />

                <div class="form-group password-field-wrap">
                    <label for="password" class="field-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
                    <span class="field-error">@error('password') {{ $message }} @enderror</span>
                </div>

                <div class="form-check" style="margin-bottom:1.25rem;">
                    <input type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
                    <label for="remember">Remember this device</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Sign in</button>
            </form>

            <x-dev.quick-login />

            <p class="muted" style="margin-top:1.25rem;margin-bottom:0;text-align:center;font-size:0.85rem;">
                Field personnel access this system through the mobile application.
                <br><a href="{{ route('home') }}" data-ignore-unsaved>← Back to home</a>
            </p>
        </div>
    </div>
</div>

<link rel="stylesheet" href="{{ asset('css/riamel-landing-v3.css') }}">
<link rel="stylesheet" href="{{ asset('css/riamel-safety-v3.css') }}">
<link rel="stylesheet" href="{{ asset('css/riamel-typography-v1.css') }}">
<script src="{{ asset('js/riamel-safety-v3.js') }}" defer></script>
@endsection
