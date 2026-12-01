@php
    $user = auth()->user();
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('dashboard')],
        ['label' => 'One Dashboard', 'route' => 'one-dashboard.index', 'icon' => 'layers', 'active' => request()->routeIs('one-dashboard.index')],
    ];
    $monitoring = [
        ['label' => 'Monitoring Survei', 'route' => 'surveys.index', 'icon' => 'clipboard', 'active' => request()->routeIs('surveys.*')],
        ['label' => 'Data Tim', 'route' => 'teams.index', 'icon' => 'users', 'active' => request()->routeIs('teams.*')],
        ['label' => 'Pembagian Tugas 2027', 'route' => 'assignments.index', 'icon' => 'list-checks', 'active' => request()->routeIs('assignments.*')],
    ];
    $evaluation = [
        ['label' => 'Leaderboard', 'route' => 'leaderboard.index', 'icon' => 'trophy', 'active' => request()->routeIs('leaderboard.*')],
        ['label' => 'Laporan & Tren', 'route' => 'reports.index', 'icon' => 'chart', 'active' => request()->routeIs('reports.*')],
    ];
    $administration = [];
    if ($user->isSuperAdmin()) {
        $administration[] = ['label' => 'Manajemen Pengguna', 'route' => 'users.index', 'icon' => 'user-cog', 'active' => request()->routeIs('users.*')];
        $administration[] = ['label' => 'Riwayat Aktivitas', 'route' => 'logs.index', 'icon' => 'activity', 'active' => request()->routeIs('logs.*')];
    }
    $administration[] = ['label' => 'Pengaturan', 'route' => 'settings.index', 'icon' => 'settings', 'active' => request()->routeIs('settings.*') || request()->routeIs('import.*')];
@endphp

<aside class="sidebar" id="appSidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none">
        <img src="{{ asset('assets/img/bps-logo.jpg') }}" alt="Logo Badan Pusat Statistik">
        <span>
            <span class="brand-name d-block">Nunukan Smart Control</span>
            <span class="brand-inst d-block">BPS Kabupaten Nunukan</span>
        </span>
    </a>

    <nav class="sidebar-nav" aria-label="Navigasi utama">
        <div class="nav-section">Utama</div>
        <ul class="nav flex-column">
            @foreach($navigation as $item)
                <li class="nav-item">
                    <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ route($item['route']) }}">
                        <x-icon :name="$item['icon']" :size="16" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="nav-section">Monitoring</div>
        <ul class="nav flex-column">
            @foreach($monitoring as $item)
                <li class="nav-item">
                    <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ route($item['route']) }}">
                        <x-icon :name="$item['icon']" :size="16" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="nav-section">Evaluasi</div>
        <ul class="nav flex-column">
            @foreach($evaluation as $item)
                <li class="nav-item">
                    <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ route($item['route']) }}">
                        <x-icon :name="$item['icon']" :size="16" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="nav-section">Administrasi</div>
        <ul class="nav flex-column">
            @foreach($administration as $item)
                <li class="nav-item">
                    <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ route($item['route']) }}">
                        <x-icon :name="$item['icon']" :size="16" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="avatar">{{ $user->initials() }}</span>
            <span class="user-meta">
                <span class="user-name d-block" title="{{ $user->name }}">{{ $user->name }}</span>
                <span class="user-role">{{ $user->roleLabel() }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="logout-link" title="Keluar" aria-label="Keluar dari aplikasi">
                    <x-icon name="logout" :size="15" />
                </button>
            </form>
        </div>
    </div>
</aside>
