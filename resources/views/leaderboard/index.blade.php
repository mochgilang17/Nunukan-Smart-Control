@extends('layouts.app')

@section('title', 'Leaderboard')
@section('topbar', 'Leaderboard')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Leaderboard Kinerja Tim</h1>
            <p class="page-subtitle">Peringkat tim berdasarkan Smart Performance Score (SPS) periode terpilih.</p>
        </div>
        <div class="page-actions">
            <form method="GET" action="{{ route('leaderboard.index') }}" class="d-flex align-items-center gap-2 flex-wrap">
                <select name="period" class="form-select form-select-sm" style="width: 110px" aria-label="Periode">
                    @foreach($periods as $option)
                        <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                    @endforeach
                </select>
                <select name="category" class="form-select form-select-sm" style="width: 155px" aria-label="Jenis kegiatan">
                    <option value="all" @selected($category === 'all')>Semua jenis</option>
                    @foreach(\App\Models\Survey::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <x-icon name="filter" :size="14" /> Terapkan
                </button>
            </form>
            @if(auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('leaderboard.refresh') }}" data-confirm="Hitung ulang dan simpan nilai SPS untuk periode ini?">
                    @csrf
                    <input type="hidden" name="period" value="{{ $period }}">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="refresh" :size="14" /> Hitung Ulang SPS
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if($best)
        <div class="leader-highlight">
            <div class="highlight-card">
                <span class="highlight-icon"><x-icon name="trophy" :size="20" /></span>
                <div class="min-w-0">
                    <div class="highlight-label">Best Performing Team</div>
                    <div class="highlight-name">{{ $best['team']->name }}</div>
                    <div class="highlight-meta">{{ $best['team']->leader?->name ?? 'Ketua belum ditetapkan' }} &middot; {{ $best['surveys_count'] }} kegiatan</div>
                </div>
                <div class="highlight-score">
                    <div class="value">{{ number_format($best['sps'], 2, ',', '.') }}</div>
                    <div class="label">{{ $best['status_label'] }}</div>
                </div>
            </div>

            <div class="highlight-card improvement">
                <span class="highlight-icon"><x-icon name="flag" :size="20" /></span>
                <div class="min-w-0">
                    <div class="highlight-label">Team That Needs Improvement</div>
                    @if($needsImprovement)
                        <div class="highlight-name">{{ $needsImprovement['team']->name }}</div>
                        <div class="highlight-meta">{{ $needsImprovement['team']->leader?->name ?? 'Ketua belum ditetapkan' }} &middot; {{ $needsImprovement['surveys_count'] }} kegiatan</div>
                    @else
                        <div class="highlight-name">Belum tersedia</div>
                        <div class="highlight-meta">Diperlukan minimal dua tim dengan data penilaian.</div>
                    @endif
                </div>
                @if($needsImprovement)
                    <div class="highlight-score">
                        <div class="value">{{ number_format($needsImprovement['sps'], 2, ',', '.') }}</div>
                        <div class="label">{{ $needsImprovement['status_label'] }}</div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Peringkat Tim</h2>
                <div class="panel-sub">Periode {{ $period }} &middot; {{ $category === 'all' ? 'Semua jenis kegiatan' : (\App\Models\Survey::CATEGORIES[$category] ?? $category) }}</div>
            </div>
            <span class="badge-soft">{{ $eligible->count() }} tim dinilai</span>
        </div>

        @if($eligible->isEmpty())
            <x-empty icon="trophy" title="Belum ada tim yang memenuhi syarat penilaian" text="Ranking hanya dihitung dari tim yang memiliki kegiatan dengan target dan data penilaian. Tim tanpa data tidak dianggap berkinerja nol." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th style="width: 70px">Peringkat</th>
                            <th>Nama Tim</th>
                            <th style="width: 130px">Nilai SPS</th>
                            <th style="width: 160px">Capaian Realisasi</th>
                            <th>Komponen Penilaian</th>
                            <th>Status Kinerja</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($eligible as $index => $row)
                            <tr>
                                <td>
                                    <span class="rank-badge {{ $index < 3 ? 'top-'.($index + 1) : '' }}">{{ $index + 1 }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('teams.show', [$row['team'], 'period' => $period]) }}" class="row-title">{{ $row['team']->name }}</a>
                                    <span class="row-sub">{{ $row['team']->leader?->name ?? 'Ketua belum ditetapkan' }} &middot; {{ $row['surveys_count'] }} kegiatan</span>
                                </td>
                                <td>
                                    <div class="score-cell">
                                        <div class="score-main">{{ number_format($row['sps'], 2, ',', '.') }}</div>
                                        <div class="score-sub">dari 100</div>
                                    </div>
                                </td>
                                <td>
                                    <x-progress :value="$row['achievement'] ?? 0" show-label />
                                    <div class="row-sub">{{ number_id($row['realization_total']) }} / {{ number_id($row['target_total']) }}</div>
                                </td>
                                <td>
                                    <div class="component-mini-grid">
                                        <span>Target <strong>{{ $row['target_score'] !== null ? number_format($row['target_score'], 1, ',', '.') : '—' }}</strong></span>
                                        <span>Waktu <strong>{{ $row['time_score'] !== null ? number_format($row['time_score'], 1, ',', '.') : '—' }}</strong></span>
                                        <span>Kualitas <strong>{{ $row['quality_score'] !== null ? number_format($row['quality_score'], 1, ',', '.') : '—' }}</strong></span>
                                        <span>Pelaporan <strong>{{ $row['reporting_score'] !== null ? number_format($row['reporting_score'], 1, ',', '.') : '—' }}</strong></span>
                                    </div>
                                </td>
                                <td><x-status :status="$row['status']" :label="$row['status_label']" /></td>
                                <td class="cell-actions">
                                    <a href="{{ route('teams.show', [$row['team'], 'period' => $period]) }}" class="btn-icon" title="Detail tim">
                                        <x-icon name="chevron-right" :size="15" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="panel-foot">
            SPS dihitung dari kegiatan yang menjadi tanggung jawab atau penugasan tim. Capaian target dibatasi maksimal 100%.
        </div>
    </div>

    @if($ineligible->isNotEmpty())
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Tim Belum Memenuhi Syarat Penilaian</h2>
                    <div class="panel-sub">Tidak diberi peringkat dan tidak dianggap berkinerja nol</div>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Nama Tim</th>
                            <th>Ketua Tim</th>
                            <th class="num">Kegiatan</th>
                            <th class="num">Target</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ineligible as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('teams.show', [$row['team'], 'period' => $period]) }}" class="row-title">{{ $row['team']->name }}</a>
                                    <span class="row-sub">{{ $row['team']->code }}</span>
                                </td>
                                <td>{{ $row['team']->leader?->name ?? '-' }}</td>
                                <td class="num">{{ $row['surveys_count'] }}</td>
                                <td class="num">{{ number_id($row['target_total']) }}</td>
                                <td class="muted-cell">
                                    @if($row['surveys_count'] === 0)
                                        Belum memiliki kegiatan pada periode ini.
                                    @elseif($row['target_total'] <= 0)
                                        Kegiatan belum memiliki target yang dapat dinilai.
                                    @else
                                        Data penilaian belum lengkap.
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <h2>Metode Penilaian Smart Performance Score</h2>
        </div>
        <div class="panel-body">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="formula-card">
                        <strong>Rumus SPS:</strong> (Target &times; 50%) + (Waktu &times; 25%) + (Kualitas &times; 15%) + (Pelaporan &times; 10%).
                        Seluruh komponen menggunakan skala 0–100. Bila salah satu komponen belum tersedia, bobot komponen yang tersedia dinormalisasi ulang agar total tetap 100%.
                    </div>
                    <div class="mt-3">
                        @foreach($indicators as $indicator)
                            <span class="weight-chip">
                                {{ $indicator->name }}
                                <span class="w">{{ number_format($indicator->weight * 100, 0, ',', '.') }}%</span>
                            </span>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="helper-note">
                        <strong>Ketepatan waktu</strong> dihitung dari perbandingan progres aktual dengan jadwal linier antara tanggal mulai dan deadline.
                        Nilai <strong>kualitas</strong> dan <strong>kedisiplinan pelaporan</strong> diisi oleh Super Admin melalui halaman detail tim.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
