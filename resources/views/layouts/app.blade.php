<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Riamel Poultry Farm')</title>
    <link rel="icon" type="image/jpeg" href="{{ $farmLogoUrl ?? asset('images/riamel-logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-admin-v2.css') }}">
    <link rel="stylesheet" href="{{ asset('css/riamel-typography-v1.css') }}">
    @stack('styles')
</head>
<body>
    @yield('content')
    @stack('scripts')
</body>
</html>
