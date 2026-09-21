<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Riamel Poultry Farm Management System — centralized monitoring, analytics, and operations for integrator-based broiler farms in Kidapawan City.">
    <title>@yield('title', 'Riamel Poultry Farm')</title>
    <link rel="icon" type="image/jpeg" href="{{ $farmLogoUrl ?? asset('images/riamel-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/riamel-landing-v3.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-landing-pro.css') }}">
    @stack('styles')
</head>
<body class="landing-page">
    @if (session('success'))
        <div class="landing-alert-wrap">
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        </div>
    @endif
    @yield('content')
    <script src="{{ asset('js/riamel-landing.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
