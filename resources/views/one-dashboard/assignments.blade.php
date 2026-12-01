@extends('layouts.app')

@section('title', 'Pembagian Tugas 2027')
@section('topbar', 'Pembagian Tugas 2027')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Pembagian Tugas 2027</h1>
            <p class="page-subtitle">Rencana pembagian tugas dan tanggung jawab pegawai BPS Kabupaten Nunukan.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('one-dashboard.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-icon name="arrow-left" :size="14" /> One Dashboard
            </a>
            @if($teams->isNotEmpty())
                <button type="button" class="btn btn-outline-secondary btn-sm" data-details-toggle="#workPlanDetails" data-label-open="Tutup semua rincian" data-label-closed="Buka semua rincian">
                    <x-icon name="list-checks" :size="14" /> <span data-details-label>Buka semua rincian</span>
                </button>
            @endif
        </div>
    </div>

    <div class="panel">
        <div class="panel-body">
            <div class="info-text">
                <p class="mb-1"><strong>{{ $workPlan['title'] }}</strong></p>
                <p class="mb-1 text-muted">{{ $workPlan['subtitle'] }} &middot; Sumber: {{ $workPlan['source'] }}</p>
                <p class="mb-0">{{ $workPlan['note'] }}</p>
            </div>
        </div>
    </div>

    <div class="stat-grid is-three">
        <div class="stat-card is-accent">
            <div>
                <div class="stat-label">Pegawai</div>
                <div class="stat-value">{{ number_id($totalEmployees) }}</div>
                <div class="stat-meta">Nama samaran</div>
            </div>
            <span class="stat-icon"><x-icon name="users" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Tim Kerja</div>
                <div class="stat-value">{{ number_id($allTeams->count()) }}</div>
                <div class="stat-meta">Enam unit kerja</div>
            </div>
            <span class="stat-icon"><x-icon name="layers" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Butir Tugas</div>
                <div class="stat-value">{{ number_id($totalDuties) }}</div>
                <div class="stat-meta">Rencana penugasan</div>
            </div>
            <span class="stat-icon"><x-icon name="list-checks" :size="18" /></span>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body tight">
            <form method="GET" action="{{ route('assignments.index') }}" class="filter-bar">
                <div class="filter-field grow">
                    <label class="form-label" for="q">Pencarian</label>
                    <div class="search-field">
                        <x-icon name="search" :size="15" />
                        <input type="text" name="q" id="q" class="form-control form-control-sm" value="{{ $q }}" placeholder="Cari nama, jabatan, atau tugas...">
                    </div>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="team">Tim Kerja</label>
                    <select name="team" id="team" class="form-select form-select-sm">
                        <option value="">Semua tim</option>
                        @foreach($allTeams as $team)
                            <option value="{{ $team['code'] }}" @selected($teamCode === $team['code'])>{{ $team['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="filter" :size="14" /> Terapkan
                    </button>
                    <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if($teams->isEmpty())
        <div class="panel">
            <x-empty icon="users" title="Tidak ada data yang sesuai" text="Ubah kata kunci atau filter tim untuk melihat pembagian tugas." />
        </div>
    @else
        <div id="workPlanDetails">
            @foreach($teams as $team)
                <div class="panel" id="team-{{ $team['code'] }}">
                    <div class="panel-head">
                        <div>
                            <h2>{{ $team['name'] }}</h2>
                            <div class="panel-sub">{{ $team['description'] }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge-soft">{{ $team['code'] }}</span>
                            <span class="badge-soft">{{ number_id($team['employee_count']) }} pegawai</span>
                            <span class="badge-soft">{{ number_id($team['duty_count']) }} butir tugas</span>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th style="width: 170px">Nama</th>
                                    <th>Jabatan / Peran</th>
                                    <th class="num">Jumlah</th>
                                    <th>Rincian Tugas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($team['employees'] as $employee)
                                    <tr>
                                        <td>
                                            <span class="employee-name">{{ $employee['name'] }}</span>
                                            <span class="row-sub">{{ $team['short_name'] }}</span>
                                        </td>
                                        <td>{{ $employee['role'] }}</td>
                                        <td class="num">{{ number_id(count($employee['duties'])) }}</td>
                                        <td>
                                            <details class="duty-details">
                                                <summary>
                                                    <span class="badge-soft">{{ number_id(count($employee['duties'])) }} butir</span>
                                                    <span class="duty-summary-text">Lihat rincian</span>
                                                </summary>
                                                <ol class="duty-list">
                                                    @foreach($employee['duties'] as $duty)
                                                        <li>{{ $duty }}</li>
                                                    @endforeach
                                                </ol>
                                            </details>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
