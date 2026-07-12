<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] ?? 'Report' }}</title>
    @include('reports.partials.styles')
</head>
<body>
    @include('reports.partials.header')
    @include('reports.partials.meta')
    @include('reports.partials.summary-cards')
    @include('reports.partials.charts')
    @include('reports.partials.table')
    @include('reports.partials.photo-evidence')
    @include('reports.partials.insights')
    @include('reports.partials.sections')
    @include('reports.partials.footer')
</body>
</html>
