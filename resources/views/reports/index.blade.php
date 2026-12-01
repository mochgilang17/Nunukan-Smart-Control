@extends('layouts.app')

@section('title', 'Laporan & Tren')
@section('topbar', 'Laporan & Tren')

@php
    $exportFilters = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Laporan &amp; Tren</h1>
            <p class="page-subtitle">Rekap target, realisasi, tren perkembangan, dan kinerja tim periode {{ $period }}.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.export.excel', $exportFilters) }}" class="btn btn-outline-primary">
                <x-icon name="file-spreadsheet" :size="15" /> Ekspor Excel
            </a>
            <a href="{{ route('reports.export.pdf', $exportFilters) }}" class="btn btn-outline-secondary">
                <x-icon name="printer" :size="15" /> Ekspor PDF
            </a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body tight">
            <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
                <div class="filter-field" style="min-width: 120px">
                    <label for="period" class="form-label">Periode</label>
                    <select name="period" id="period" class="form-select form-select-sm">
                        @foreach($periods as $option)
                            <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field" style="min-width: 170px">
                    <label for="category" class="form-label">Jenis Kegiatan</label>
                    <select name="category" id="category" class="form-select form-select-sm">
                        <option value="all" @selected($category === 'all')>Semua jenis</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if(auth()->user()->isExecutive())
                    <div class="filter-field" style="min-width: 220px">
                        <label for="team_id" class="form-label">Tim</label>
                        <select name="team_id" id="team_id" class="form-select form-select-sm">
                            <option value="">Semua tim</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}" @selected($teamId == $team->id)>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="filter" :size="14" /> Terapkan
                    </button>
                    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="stat-grid is-four">
        <div class="stat-card">
            <div>
                <div class="stat-label">Kegiatan Tercatat</div>
                <div class="stat-value">{{ number_id($surveys->count()) }}</div>
                <div class="stat-meta">{{ $completed->count() }} selesai &middot; {{ $late->count() }} terlambat</div>
            </div>
            <span class="stat-icon"><x-icon name="clipboard" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Target</div>
                <div class="stat-value">{{ number_id($targetTotal) }}</div>
                <div class="stat-meta">Akumulasi seluruh kegiatan</div>
            </div>
            <span class="stat-icon"><x-icon name="target" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Realisasi</div>
                <div class="stat-value">{{ number_id($realizationTotal) }}</div>
                <div class="stat-meta">Capaian dihitung maksimal 100%</div>
            </div>
            <span class="stat-icon"><x-icon name="trending-up" :size="18" /></span>
        </div>
        <div class="stat-card is-accent">
            <div>
                <div class="stat-label">Capaian Keseluruhan</div>
                <div class="stat-value">{{ number_format($achievement, 1, ',', '.') }}<small>%</small></div>
                <div class="stat-meta">Terhadap total target</div>
            </div>
            <span class="stat-icon"><x-icon name="percent" :size="18" /></span>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Target dibandingkan Realisasi per Tim</h2>
                    <div class="panel-sub">Nilai kumulatif kegiatan yang memenuhi syarat penilaian</div>
                </div>
            </div>
            <div class="panel-body">
                @if($teamChart->isEmpty())
                    <div class="chart-empty">Belum ada data target dan realisasi untuk ditampilkan.</div>
                @else
                    <div class="chart-box">
                        <canvas id="teamChart" aria-label="Grafik target dan realisasi per tim" role="img"></canvas>
                    </div>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Perkembangan Realisasi</h2>
                    <div class="panel-sub">Akumulasi realisasi per bulan pada periode {{ $period }}</div>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-box">
                    <canvas id="trendChart" aria-label="Grafik tren realisasi bulanan" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Rekap Kinerja per Tim</h2>
                <div class="panel-sub">Capaian, SPS, dan status kinerja periode {{ $period }}</div>
            </div>
            <a href="{{ route('leaderboard.index', ['period' => $period, 'category' => $category]) }}" class="panel-link">Leaderboard <x-icon name="arrow-right" :size="13" /></a>
        </div>
        @if($results->isEmpty())
            <x-empty icon="users" title="Belum ada data tim" text="Tambahkan tim dan kegiatan survei untuk melihat rekap kinerja." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Peringkat</th>
                            <th>Nama Tim</th>
                            <th class="num">Kegiatan</th>
                            <th class="num">Target</th>
                            <th class="num">Realisasi</th>
                            <th style="width: 140px">Capaian</th>
                            <th class="num">SPS</th>
                            <th>Status Kinerja</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($rank = 0)
                        @foreach($results as $row)
                            @php($rank = $row['eligible'] ? $rank + 1 : $rank)
                            <tr>
                                <td><span class="rank-badge {{ $row['eligible'] && $rank <= 3 ? 'top-'.$rank : '' }}">{{ $row['eligible'] ? $rank : '—' }}</span></td>
                                <td>
                                    <a href="{{ route('teams.show', [$row['team'], 'period' => $period]) }}" class="row-title">{{ $row['team']->name }}</a>
                                    <span class="row-sub">{{ $row['team']->leader?->name ?? 'Ketua belum ditetapkan' }}</span>
                                </td>
                                <td class="num">{{ $row['surveys_count'] }}</td>
                                <td class="num">{{ number_id($row['target_total']) }}</td>
                                <td class="num">{{ number_id($row['realization_total']) }}</td>
                                <td>
                                    @if($row['achievement'] !== null)
                                        <x-progress :value="$row['achievement']" show-label />
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="num fw-600">{{ $row['eligible'] ? number_format($row['sps'], 2, ',', '.') : '—' }}</td>
                                <td><x-status :status="$row['status']" :label="$row['status_label']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Kegiatan Selesai</h2>
                    <div class="panel-sub">{{ $completed->count() }} kegiatan</div>
                </div>
            </div>
            @if($completed->isEmpty())
                <x-empty icon="check-circle" title="Belum ada kegiatan selesai" text="Kegiatan yang telah mencapai target atau ditandai selesai akan muncul di sini." />
            @else
                <div class="table-wrap">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Tim</th>
                                <th class="num">Capaian</th>
                                <th>Deadline</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($completed as $survey)
                                <tr>
                                    <td>
                                        <a href="{{ route('surveys.show', $survey) }}" class="row-title">{{ $survey->name }}</a>
                                        <span class="row-sub">{{ $survey->code }}</span>
                                    </td>
                                    <td>{{ $survey->team?->name ?? '-' }}</td>
                                    <td class="num">{{ percent_id($survey->progress_percent) }}</td>
                                    <td class="text-nowrap">{{ id_date($survey->deadline) }}</td>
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
                    <h2>Kegiatan Terlambat</h2>
                    <div class="panel-sub">{{ $late->count() }} kegiatan melewati deadline</div>
                </div>
            </div>
            @if($late->isEmpty())
                <x-empty icon="check-circle" title="Tidak ada kegiatan terlambat" text="Seluruh kegiatan pada filter ini masih dalam batas waktu." />
            @else
                <div class="table-wrap">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Tim</th>
                                <th class="num">Capaian</th>
                                <th>Deadline</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($late as $survey)
                                <tr>
                                    <td>
                                        <a href="{{ route('surveys.show', $survey) }}" class="row-title">{{ $survey->name }}</a>
                                        <span class="row-sub">{{ $survey->code }}</span>
                                    </td>
                                    <td>{{ $survey->team?->name ?? '-' }}</td>
                                    <td class="num text-danger">{{ percent_id($survey->progress_percent) }}</td>
                                    <td class="text-nowrap">
                                        {{ id_date($survey->deadline) }}
                                        @if($survey->days_remaining !== null)
                                            <span class="row-sub text-danger">{{ abs($survey->days_remaining) }} hari lewat</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#6b7785';

        const teamCanvas = document.getElementById('teamChart');
        if (teamCanvas) {
            const teamData = @json($teamChart);
            new Chart(teamCanvas, {
                type: 'bar',
                data: {
                    labels: teamData.map(function (row) { return row.short; }),
                    datasets: [
                        {
                            label: 'Target',
                            data: teamData.map(function (row) { return row.target; }),
                            backgroundColor: '#dbe5ef',
                            borderColor: '#c9d7e5',
                            borderWidth: 1,
                            borderRadius: 2,
                            maxBarThickness: 34
                        },
                        {
                            label: 'Realisasi',
                            data: teamData.map(function (row) { return row.realization; }),
                            backgroundColor: '#145c9e',
                            borderColor: '#145c9e',
                            borderWidth: 1,
                            borderRadius: 2,
                            maxBarThickness: 34
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, padding: 16, usePointStyle: true } },
                        tooltip: {
                            callbacks: {
                                title: function (items) {
                                    const row = teamData[items[0].dataIndex];
                                    return row ? row.name : '';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: false } },
                        y: { beginAtZero: true, grid: { color: '#eef2f6' }, border: { display: false }, ticks: { precision: 0 } }
                    }
                }
            });
        }

        const trendCanvas = document.getElementById('trendChart');
        if (trendCanvas) {
            const monthly = @json($monthly);
            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: monthly.map(function (row) { return row.label; }),
                    datasets: [{
                        label: 'Realisasi kumulatif',
                        data: monthly.map(function (row) { return row.cumulative; }),
                        borderColor: '#145c9e',
                        backgroundColor: 'rgba(20, 92, 158, 0.08)',
                        borderWidth: 2,
                        pointRadius: 2.5,
                        pointBackgroundColor: '#145c9e',
                        tension: 0.25,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: '#eef2f6' }, border: { display: false }, ticks: { precision: 0 } }
                    }
                }
            });
        }
    });
</script>
@endpush
