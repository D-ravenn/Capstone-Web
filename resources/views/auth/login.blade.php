@extends('layouts.app')

@section('title', 'Login — Riamel Poultry Farm')

@section('content')
<div class="auth-split">
    <aside class="auth-split-left">
        <img
            class="auth-brand-logo"
            src="{{ $farmLogoUrl ?? asset('images/riamel-logo.jpg') }}"
            alt="{{ $farmDisplayName ?? 'Riamel Poultry Farm' }}"
            width="120"
            height="120"
        >
        <h1>{{ $farmDisplayName ?? 'Riamel Poultry Farm' }}</h1>
        <p class="tagline">Helping poultry farms manage operations efficiently.</p>
        <p class="desc">
            Sign in to monitor batches, inventory, mortality, environmental data, visitors, and farm reports.
            Built for managers and secretaries who need clarity and control.
        </p>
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
