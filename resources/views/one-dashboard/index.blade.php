@extends('layouts.app')

@section('title', 'One Dashboard')
@section('topbar', 'One Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">One Dashboard</h1>
            <p class="page-subtitle">{{ $purpose }}</p>
        </div>
        <div class="page-actions">
            <form method="GET" action="{{ route('one-dashboard.index') }}" class="d-flex align-items-center gap-2">
                <label for="period" class="form-label mb-0 text-nowrap">Periode</label>
                <select name="period" id="period" class="form-select form-select-sm" style="width: 110px" onchange="this.form.submit()">
                    @foreach($periods as $option)
                        <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-icon name="list-checks" :size="14" /> Pembagian Tugas 2027
            </a>
        </div>
    </div>

    <div class="stat-grid">
        @foreach($healthOptions as $key => $option)
            @php
                $healthIcon = match ($key) {
                    'green' => 'check-circle',
                    'blue' => 'activity',
                    'yellow' => 'clock',
                    'red' => 'alert-triangle',
                    default => 'alert-circle',
                };
            @endphp
            <div class="stat-card health-card is-{{ $key }}">
                <div>
                    <div class="stat-label">
                        <span class="health-dot is-{{ $key }}"></span>
                        {{ $option['label'] }}
                    </div>
                    <div class="stat-value">{{ number_id($healthCounts[$key] ?? 0) }}</div>
                    <div class="stat-meta">{{ $option['criteria'] }}</div>
                </div>
                <span class="stat-icon"><x-icon :name="$healthIcon" :size="18" /></span>
            </div>
        @endforeach
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Pekerjaan Prioritas</h2>
                    <div class="panel-sub">Pekerjaan yang melewati deadline, mendekati deadline, atau belum diperbarui perlu ditindaklanjuti lebih dahulu</div>
                </div>
                <span class="badge-soft">{{ $priorities->count() }} pekerjaan</span>
            </div>

            @if($priorities->isEmpty())
                <x-empty icon="check-circle" title="Tidak ada pekerjaan prioritas" text="Seluruh kegiatan pada periode ini berada dalam kondisi terkendali." />
            @else
                <div class="table-wrap">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Tim</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($priorities as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('surveys.show', $item['survey']) }}" class="row-title">{{ $item['survey']->name }}</a>
                                        <span class="row-sub">{{ $item['survey']->code }}</span>
                                    </td>
                                    <td>{{ $item['survey']->team?->name ?? '-' }}</td>
                                    <td class="text-nowrap">{{ id_date($item['survey']->deadline) }}</td>
                                    <td>
                                        <span class="health-badge is-{{ $item['health'] }}">
                                            <span class="health-dot is-{{ $item['health'] }}"></span>
                                            {{ $healthOptions[$item['health']]['label'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="health-reason is-{{ $item['health'] }}">{{ $item['reason'] }}</span>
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
                    <h2>Arti Status</h2>
                    <div class="panel-sub">Indikator otomatis pengendalian pekerjaan</div>
                </div>
            </div>
            <div class="panel-body">
                <div class="health-legend">
                    @foreach($healthOptions as $key => $option)
                        <div class="health-legend-item">
                            <span class="health-dot is-{{ $key }}"></span>
                            <div>
                                <div class="health-legend-label">
                                    {{ $option['label'] }}
                                    <span class="health-legend-count">{{ number_id($healthCounts[$key] ?? 0) }}</span>
                                </div>
                                <div class="health-legend-meta">{{ $option['criteria'] }} &middot; {{ $option['action'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Dashboard Rapat Pimpinan Senin</h2>
                <div class="panel-sub">Rekap pekerjaan per tim periode {{ $period }}, termasuk kegiatan pendukung. Kegiatan bersama dapat muncul pada lebih dari satu tim.</div>
            </div>
            <a href="{{ route('reports.index', ['period' => $period]) }}" class="panel-link">
                Laporan <x-icon name="arrow-right" :size="13" />
            </a>
        </div>
        <div class="table-wrap">
            <table class="table-clean">
                <thead>
                    <tr>
                        <th>Tim</th>
                        <th class="num">Total</th>
                        <th class="num">Selesai</th>
                        <th class="num">Berjalan</th>
                        <th class="num">Terlambat</th>
                        <th class="num">Perlu Perhatian</th>
                        <th style="width: 170px">Capaian</th>
                        <th class="num">Kualitas</th>
                        <th class="num">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teamRows as $row)
                        <tr>
                            <td>
                                <a href="{{ route('teams.show', $row['team']) }}" class="row-title">{{ $row['team']->name }}</a>
                                <span class="row-sub">{{ $row['team']->leader?->name ?? 'Ketua belum ditetapkan' }}</span>
                            </td>
                            <td class="num">{{ number_id($row['total']) }}</td>
                            <td class="num">{{ number_id($row['completed']) }}</td>
                            <td class="num">{{ number_id($row['running']) }}</td>
                            <td class="num">{{ number_id($row['late']) }}</td>
                            <td class="num">{{ number_id($row['attention']) }}</td>
                            <td>
                                @if($row['percent'] !== null)
                                    <x-progress :value="$row['percent']" show-label />
                                @else
                                    <span class="muted-cell">Belum ada kegiatan</span>
                                @endif
                            </td>
                            <td class="num">{{ $row['quality'] !== null ? number_id($row['quality'], 1) : '-' }}</td>
                            <td class="num">{{ $row['time'] !== null ? number_id($row['time'], 1) : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="muted-cell text-center py-4">Belum ada tim yang dapat ditampilkan.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="num">{{ number_id($totalRow['total']) }}</td>
                        <td class="num">{{ number_id($totalRow['completed']) }}</td>
                        <td class="num">{{ number_id($totalRow['running']) }}</td>
                        <td class="num">{{ number_id($totalRow['late']) }}</td>
                        <td class="num">{{ number_id($totalRow['attention']) }}</td>
                        <td>{{ $totalRow['percent'] !== null ? percent_id($totalRow['percent']) : '-' }}</td>
                        <td class="num">-</td>
                        <td class="num">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Aspek Pengendalian</h2>
                    <div class="panel-sub">Aspek pekerjaan yang dipantau dalam satu dashboard</div>
                </div>
                <span class="badge-soft">{{ count($aspects) }} aspek</span>
            </div>
            <div class="panel-body">
                <div class="aspect-grid">
                    @foreach($aspects as $aspect)
                        <div class="aspect-card">
                            <div class="aspect-name">{{ $aspect['name'] }}</div>
                            <div class="aspect-indicator">{{ $aspect['indicator'] }}</div>
                            <div class="aspect-foot">
                                <span class="badge-soft">{{ $aspect['pic'] }}</span>
                                @if($aspect['team_code'])
                                    <span class="badge-soft">{{ $aspect['team_code'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Mekanisme Mingguan</h2>
                    <div class="panel-sub">Ritme pengendalian dari PJK sampai Kepala BPS</div>
                </div>
            </div>
            <div class="panel-body">
                <ul class="timeline">
                    @foreach($weeklyMechanism as $step)
                        <li>
                            <div>
                                <div class="time">{{ $step['time'] }}</div>
                                <div class="who">{{ $step['pic'] }}</div>
                            </div>
                            <div class="activity">{{ $step['activity'] }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Lima Aturan Wajib</h2>
                    <div class="panel-sub">Syarat minimum pencatatan pekerjaan</div>
                </div>
            </div>
            <div class="panel-body">
                <ul class="rule-list">
                    @foreach($rules as $rule)
                        <li>
                            <x-icon name="check-circle" :size="15" />
                            <span>{{ $rule }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Pembagian Tugas 2027</h2>
                    <div class="panel-sub">Rencana penugasan 27 pegawai dalam 6 tim kerja</div>
                </div>
                <a href="{{ route('assignments.index') }}" class="panel-link">
                    Lihat semua <x-icon name="arrow-right" :size="13" />
                </a>
            </div>
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Tim Kerja</th>
                            <th class="num">Pegawai</th>
                            <th class="num">Butir Tugas</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($workPlanTeams as $team)
                            <tr>
                                <td>
                                    <span class="row-title">{{ $team['name'] }}</span>
                                    <span class="row-sub">{{ $team['code'] }} &middot; {{ $team['short_name'] }}</span>
                                </td>
                                <td class="num">{{ number_id($team['employee_count']) }}</td>
                                <td class="num">{{ number_id($team['duty_count']) }}</td>
                                <td class="cell-actions">
                                    <a href="{{ route('assignments.index', ['team' => $team['code']]) }}" class="btn-icon" title="Lihat rincian tim">
                                        <x-icon name="chevron-right" :size="15" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="num">{{ number_id($totalEmployees) }}</td>
                            <td class="num">{{ number_id($totalDuties) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="helper-note">
        Status pada dashboard ini dihitung dari data monitoring survei. Daftar Pembagian Tugas 2027 merupakan rencana penugasan dan belum memiliki target, realisasi, atau deadline resmi. Lengkapi data tersebut melalui menu Monitoring Survei agar ikut terhitung dalam pengendalian dan penilaian kinerja.
    </div>
@endsection
