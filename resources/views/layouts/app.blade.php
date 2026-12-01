<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('bps.app_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/bps-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('head')
</head>
<body class="app-body">
<div class="app-shell">
    @include('partials.sidebar')

    <div class="app-main">
        @include('partials.topbar')

        <main class="app-content">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} {{ config('bps.institution') }}. Seluruh hak cipta dilindungi.</span>
            <span>{{ config('bps.tagline') }}</span>
        </footer>
    </div>
</div>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
