@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')
@section('topbar', 'Riwayat Aktivitas')

@php
    $actionLabels = [
        'login' => 'Masuk',
        'logout' => 'Keluar',
        'login.failed' => 'Percobaan masuk gagal',
        'survey.created' => 'Kegiatan ditambahkan',
        'survey.updated' => 'Kegiatan diperbarui',
        'survey.deleted' => 'Kegiatan dihapus',
        'survey.completed' => 'Kegiatan diselesaikan',
        'survey.reopened' => 'Kegiatan dibuka kembali',
        'survey.notes_updated' => 'Catatan diperbarui',
        'realization.created' => 'Realisasi ditambahkan',
        'assessment.saved' => 'Penilaian disimpan',
        'team.created' => 'Tim ditambahkan',
        'team.updated' => 'Tim diperbarui',
        'team.deleted' => 'Tim dihapus',
        'team.member_added' => 'Anggota tim ditambahkan',
        'team.member_removed' => 'Anggota tim dikeluarkan',
        'user.created' => 'Pengguna ditambahkan',
        'user.updated' => 'Pengguna diperbarui',
        'user.status_changed' => 'Status pengguna diubah',
        'user.password_reset' => 'Kata sandi direset',
        'profile.updated' => 'Profil diperbarui',
        'profile.password_changed' => 'Kata sandi diubah',
        'settings.weights_updated' => 'Bobot penilaian diubah',
        'import.completed' => 'Import data',
        'leaderboard.refreshed' => 'Leaderboard dihitung ulang',
    ];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Riwayat Aktivitas</h1>
            <p class="page-subtitle">Jejak audit perubahan data dan aktivitas pengguna dalam aplikasi.</p>
        </div>
        <div class="page-actions">
            <span class="badge-soft">{{ $logs->total() }} catatan</span>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body tight">
            <form method="GET" action="{{ route('logs.index') }}" class="filter-bar">
                <div class="filter-field grow">
                    <label for="q" class="form-label">Pencarian</label>
                    <div class="search-field">
                        <x-icon name="search" :size="15" />
                        <input type="text" name="q" id="q" class="form-control form-control-sm" value="{{ $filters['q'] ?? '' }}" placeholder="Cari deskripsi atau nama pengguna...">
                    </div>
                </div>
                <div class="filter-field" style="min-width: 220px">
                    <label for="action" class="form-label">Jenis Aktivitas</label>
                    <select name="action" id="action" class="form-select form-select-sm">
                        <option value="">Semua aktivitas</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>
                                {{ $actionLabels[$action] ?? $action }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="filter" :size="14" /> Terapkan
                    </button>
                    <a href="{{ route('logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Catatan Aktivitas</h2>
                <div class="panel-sub">Diurutkan dari aktivitas terbaru</div>
            </div>
        </div>

        @if($logs->isEmpty())
            <x-empty icon="activity" title="Belum ada catatan aktivitas" text="Belum ada aktivitas yang sesuai dengan filter yang dipilih." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th style="width: 160px">Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>Entitas</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td class="text-nowrap">
                                    <div class="row-title">{{ id_datetime($log->created_at) }}</div>
                                    <span class="row-sub">{{ $log->created_at?->diffForHumans() }}</span>
                                </td>
                                <td>
                                    @if($log->user)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar avatar-sm">{{ $log->user->initials() }}</span>
                                            <span class="min-w-0">
                                                <span class="row-title">{{ $log->user->name }}</span>
                                                <span class="row-sub">{{ $log->user->roleLabel() }}</span>
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-muted">Sistem</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="log-action">{{ $actionLabels[$log->action] ?? $log->action }}</span>
                                    <span class="code-chip d-block mt-1">{{ $log->action }}</span>
                                </td>
                                <td class="muted-cell">{{ $log->description }}</td>
                                <td>
                                    @if($log->subject_type)
                                        <span class="small-muted">{{ class_basename($log->subject_type) }}</span>
                                        <span class="code-chip">#{{ $log->subject_id }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="small-muted text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        @endif
    </div>

    <div class="helper-note mt-3">
        Riwayat aktivitas bersifat baca-saja dan tidak dapat dihapus dari aplikasi. Catatan ini digunakan untuk kebutuhan audit internal.
    </div>
@endsection
