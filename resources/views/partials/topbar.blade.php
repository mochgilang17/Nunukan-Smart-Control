@php
    $now = now()->locale('id');
@endphp

<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" id="sidebarToggle" aria-label="Buka navigasi">
            <x-icon name="menu" :size="18" />
        </button>
        <div class="topbar-crumb">
            <span>{{ config('bps.short_institution') }}</span>
            <span class="sep">/</span>
            <span class="current">@yield('topbar', 'Dashboard')</span>
        </div>
    </div>

    <div class="topbar-right">
        <span class="topbar-date">
            <x-icon name="calendar" :size="14" />
            {{ $now->translatedFormat('l, j F Y') }}
        </span>
        <span class="topbar-system"><span class="dot"></span> Sistem Aktif</span>
    </div>
</header>
