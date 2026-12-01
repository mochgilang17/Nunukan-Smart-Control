@extends('layouts.app')

@section('title', 'Monitoring Survei')
@section('topbar', 'Monitoring Survei')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Monitoring Survei</h1>
            <p class="page-subtitle">Kelola target, realisasi, jadwal, dan status seluruh kegiatan survei BPS Kabupaten Nunukan.</p>
        </div>
        <div class="page-actions">
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('surveys.create') }}" class="btn btn-primary">
                    <x-icon name="plus" :size="15" /> Tambah Survei
                </a>
            @endif
        </div>
    </div>

    <div class="panel">
        <div class="panel-body tight">
            <form method="GET" action="{{ route('surveys.index') }}" class="filter-bar">
                <div class="filter-field grow">
                    <label class="form-label" for="q">Pencarian</label>
                    <div class="search-field">
                        <x-icon name="search" :size="15" />
                        <input type="text" name="q" id="q" class="form-control form-control-sm" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau kode survei...">
                    </div>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="team_id">Tim</label>
                    <select name="team_id" id="team_id" class="form-select form-select-sm">
                        <option value="">Semua tim</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" @selected(($filters['team_id'] ?? null) == $team->id)>{{ $team->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="running" @selected(($filters['status'] ?? null) === 'running')>Berjalan</option>
                        <option value="late" @selected(($filters['status'] ?? null) === 'late')>Terlambat</option>
                        <option value="completed" @selected(($filters['status'] ?? null) === 'completed')>Selesai</option>
                        <option value="planned" @selected(($filters['status'] ?? null) === 'planned')>Direncanakan</option>
                        <option value="cancelled" @selected(($filters['status'] ?? null) === 'cancelled')>Dibatalkan</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="category">Jenis</label>
                    <select name="category" id="category" class="form-select form-select-sm">
                        <option value="">Semua jenis</option>
                        @foreach(\App\Models\Survey::CATEGORIES as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['category'] ?? null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field" style="min-width: 100px">
                    <label class="form-label" for="period">Periode</label>
                    <select name="period" id="period" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach($periods as $option)
                            <option value="{{ $option }}" @selected(($filters['period'] ?? null) == $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="filter" :size="14" /> Terapkan
                    </button>
                    <a href="{{ route('surveys.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Kegiatan Survei</h2>
                <div class="panel-sub">{{ $surveys->total() }} kegiatan ditemukan</div>
            </div>
            <span class="badge-soft">Halaman {{ $surveys->currentPage() }} dari {{ max(1, $surveys->lastPage()) }}</span>
        </div>

        @if($surveys->isEmpty())
            <x-empty icon="clipboard" title="Tidak ada kegiatan survei" text="Belum ada data yang sesuai dengan filter. Ubah filter atau tambahkan kegiatan baru.">
                @if(auth()->user()->isSuperAdmin())
                    <a href="{{ route('surveys.create') }}" class="btn btn-primary btn-sm mt-3">
                        <x-icon name="plus" :size="14" /> Tambah Survei
                    </a>
                @endif
            </x-empty>
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Kegiatan</th>
                            <th>Tim</th>
                            <th>Jenis</th>
                            <th class="num">Target</th>
                            <th class="num">Realisasi</th>
                            <th style="width: 150px">Capaian</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($surveys as $survey)
                            <tr>
                                <td>
                                    <a href="{{ route('surveys.show', $survey) }}" class="row-title">{{ $survey->name }}</a>
                                    <span class="row-sub">{{ $survey->code }} &middot; Periode {{ $survey->period }} &middot; {{ $survey->unit }}</span>
                                </td>
                                <td>
                                    <span class="d-block">{{ $survey->team?->name ?? '-' }}</span>
                                    <span class="row-sub">{{ $survey->leader?->name ?? 'Ketua belum ditetapkan' }}</span>
                                </td>
                                <td><span class="badge-soft">{{ \App\Models\Survey::CATEGORIES[$survey->category] ?? $survey->category }}</span></td>
                                <td class="num">{{ number_id($survey->target, 0) }}</td>
                                <td class="num">{{ number_id($survey->realisasi, 0) }}</td>
                                <td>
                                    <x-progress :value="$survey->progress_percent" show-label />
                                </td>
                                <td class="text-nowrap">
                                    {{ id_date($survey->deadline) }}
                                    @if($survey->days_remaining !== null && $survey->days_remaining >= 0 && $survey->display_status === 'running')
                                        <span class="row-sub">{{ $survey->days_remaining }} hari lagi</span>
                                    @elseif($survey->is_overdue)
                                        <span class="row-sub text-danger">{{ abs($survey->days_remaining) }} hari lewat</span>
                                    @endif
                                </td>
                                <td><x-status :status="$survey->display_status" :label="$survey->display_status_label" /></td>
                                <td class="cell-actions">
                                    <div class="action-group">
                                        <a href="{{ route('surveys.show', $survey) }}" class="btn-icon" title="Detail">
                                            <x-icon name="eye" :size="15" />
                                        </a>
                                        @if(auth()->user()->isSuperAdmin())
                                            <a href="{{ route('surveys.edit', $survey) }}" class="btn-icon" title="Edit">
                                                <x-icon name="pencil" :size="14" />
                                            </a>
                                            <form method="POST" action="{{ route('surveys.destroy', $survey) }}" class="d-inline" data-confirm="Hapus kegiatan {{ $survey->name }}? Riwayat realisasi juga akan dihapus.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon danger" title="Hapus">
                                                    <x-icon name="trash" :size="14" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $surveys->links() }}
        @endif
    </div>
@endsection
