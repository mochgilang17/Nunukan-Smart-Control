@extends('layouts.app')

@section('title', 'Dashboard')
@section('topbar', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Dashboard Monitoring</h1>
            <p class="page-subtitle">Ringkasan pelaksanaan kegiatan survei dan kinerja tim BPS Kabupaten Nunukan.</p>
        </div>
        <div class="page-actions">
            <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
                <label for="period" class="form-label mb-0 text-nowrap">Periode</label>
                <select name="period" id="period" class="form-select form-select-sm" style="width: 110px" onchange="this.form.submit()">
                    @foreach($periods as $option)
                        <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('one-dashboard.index', ['period' => $period]) }}" class="btn btn-outline-secondary btn-sm">
                <x-icon name="layers" :size="14" /> One Dashboard
            </a>
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('surveys.create') }}" class="btn btn-primary btn-sm">
                    <x-icon name="plus" :size="14" /> Tambah Survei
                </a>
            @endif
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card is-accent">
            <div>
                <div class="stat-label">Total Kegiatan Survei</div>
                <div class="stat-value">{{ number_id($totalSurveys) }}</div>
                <div class="stat-meta">Periode {{ $period }}</div>
            </div>
            <span class="stat-icon"><x-icon name="clipboard" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Tim</div>
                <div class="stat-value">{{ number_id($totalTeams) }}</div>
                <div class="stat-meta">Tim aktif</div>
            </div>
            <span class="stat-icon"><x-icon name="users" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Sedang Berjalan</div>
                <div class="stat-value">{{ number_id($runningSurveys) }}</div>
                <div class="stat-meta">Sesuai jadwal</div>
            </div>
            <span class="stat-icon"><x-icon name="activity" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Selesai</div>
                <div class="stat-value">{{ number_id($completedSurveys) }}</div>
                <div class="stat-meta">Target terpenuhi</div>
            </div>
            <span class="stat-icon"><x-icon name="check-circle" :size="18" /></span>
        </div>
        <div class="stat-card {{ $lateSurveys > 0 ? 'is-alert' : '' }}">
            <div>
                <div class="stat-label">Terlambat</div>
                <div class="stat-value">{{ number_id($lateSurveys) }}</div>
                <div class="stat-meta">Melewati deadline</div>
            </div>
            <span class="stat-icon"><x-icon name="alert-triangle" :size="18" /></span>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Progres Kegiatan</h2>
                    <div class="panel-sub">Realisasi kumulatif terhadap target periode {{ $period }}</div>
                </div>
                <a href="{{ route('reports.index', ['period' => $period]) }}" class="panel-link">
                    Laporan <x-icon name="arrow-right" :size="13" />
                </a>
            </div>
            <div class="panel-body">
                <div class="progress-summary">
                    <div class="progress-big">
                        <div class="value">{{ number_format($overallProgress, 1, ',', '.') }}%</div>
                        <div class="label">Capaian Keseluruhan</div>
                    </div>
                    <div class="progress-facts">
                        <x-progress :value="$overallProgress" class="progress-lg" />
                        <div class="fact-row">
                            <span class="fact-label">Total target</span>
                            <span class="fact-value">{{ number_id($totalTarget, 0) }}</span>
                        </div>
                        <div class="fact-row">
                            <span class="fact-label">Total realisasi</span>
                            <span class="fact-value">{{ number_id($totalRealisasi, 0) }}</span>
                        </div>
                        <div class="fact-row">
                            <span class="fact-label">Sisa target</span>
                            <span class="fact-value">{{ number_id(max(0, $totalTarget - $totalRealisasi), 0) }}</span>
                        </div>
                    </div>
                </div>

                @if($teamProgress->isNotEmpty())
                    <div class="team-progress-list">
                        <div class="section-label">Capaian per tim</div>
                        @foreach($teamProgress->take(5) as $row)
                            <div class="team-progress-item">
                                <span class="team-name" title="{{ $row['team']->name }}">{{ $row['team']->name }}</span>
                                <x-progress :value="$row['percent']" />
                                <span class="team-value">{{ number_format($row['percent'], 1, ',', '.') }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Perlu Perhatian</h2>
                    <div class="panel-sub">Kegiatan yang memerlukan tindak lanjut</div>
                </div>
                <span class="badge-soft">{{ $attention->count() }} kegiatan</span>
            </div>
            @if($attention->isEmpty())
                <x-empty icon="check-circle" title="Tidak ada kegiatan kritis" text="Seluruh kegiatan berjalan sesuai jadwal pada periode ini." />
            @else
                <div class="attention-list">
                    @foreach($attention as $item)
                        <div class="attention-item sev-{{ $item['severity'] }}">
                            <span class="attention-marker"></span>
                            <div class="attention-body">
                                <a href="{{ route('surveys.show', $item['survey']) }}" class="attention-title">{{ $item['survey']->name }}</a>
                                <div class="attention-meta">
                                    <span>{{ $item['survey']->team?->name ?? 'Tanpa tim' }}</span>
                                    <span class="separator-dot">•</span>
                                    <span class="attention-reason">{{ $item['reason'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="panel-foot">
                <a href="{{ route('surveys.index', ['period' => $period]) }}" class="btn-link">Lihat seluruh kegiatan</a>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Kegiatan Terbaru</h2>
                <div class="panel-sub">Daftar kegiatan survei terakhir yang tercatat</div>
            </div>
            <a href="{{ route('surveys.index', ['period' => $period]) }}" class="panel-link">
                Semua kegiatan <x-icon name="arrow-right" :size="13" />
            </a>
        </div>
        @if($latestSurveys->isEmpty())
            <x-empty icon="clipboard" title="Belum ada kegiatan survei" text="Tambahkan kegiatan survei untuk mulai memantau target dan realisasi." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Tim Penanggung Jawab</th>
                            <th class="num">Target</th>
                            <th class="num">Realisasi</th>
                            <th style="width: 160px">Capaian</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($latestSurveys as $survey)
                            <tr>
                                <td>
                                    <a href="{{ route('surveys.show', $survey) }}" class="row-title">{{ $survey->name }}</a>
                                    <span class="row-sub">{{ $survey->code }} &middot; {{ $survey->unit }}</span>
                                </td>
                                <td>{{ $survey->team?->name ?? '-' }}</td>
                                <td class="num">{{ number_id($survey->target, 0) }}</td>
                                <td class="num">{{ number_id($survey->realisasi, 0) }}</td>
                                <td>
                                    <x-progress :value="$survey->progress_percent" show-label />
                                </td>
                                <td class="text-nowrap">{{ id_date($survey->deadline) }}</td>
                                <td><x-status :status="$survey->display_status" :label="$survey->display_status_label" /></td>
                                <td class="cell-actions">
                                    <a href="{{ route('surveys.show', $survey) }}" class="btn-icon" title="Lihat detail">
                                        <x-icon name="chevron-right" :size="15" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Peringkat Tim</h2>
                <div class="panel-sub">Smart Performance Score periode {{ $period }}</div>
            </div>
            <a href="{{ route('leaderboard.index', ['period' => $period]) }}" class="panel-link">
                Leaderboard <x-icon name="arrow-right" :size="13" />
            </a>
        </div>
        <div class="panel-body">
            @if($leaderboard->isEmpty())
                <div class="helper-note">Belum ada tim yang memenuhi syarat penilaian pada periode ini. Lengkapi target, jadwal, dan realisasi kegiatan terlebih dahulu.</div>
            @else
                <div class="rank-strip">
                    @foreach($leaderboard as $index => $row)
                        <a href="{{ route('leaderboard.index', ['period' => $period]) }}" class="rank-mini text-decoration-none">
                            <span class="rank-number">{{ $index + 1 }}</span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="rank-team d-block">{{ $row['team']->name }}</span>
                                <span class="rank-meta">{{ $row['team']->leader?->name ?? 'Ketua belum ditetapkan' }}</span>
                            </span>
                            <span class="rank-score">
                                <span class="value d-block">{{ number_format($row['sps'], 2, ',', '.') }}</span>
                                <span class="label d-block">{{ $row['status_label'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
