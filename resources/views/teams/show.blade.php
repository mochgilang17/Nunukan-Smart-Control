@extends('layouts.app')

@section('title', $team->name)
@section('topbar', 'Detail Tim')

@php
    $user = auth()->user();
    $indicators = \App\Models\PerformanceIndicator::query()->orderBy('id')->get()->keyBy('code');
    $components = [
        ['code' => 'target', 'label' => 'Pencapaian Target', 'value' => $result['target_score']],
        ['code' => 'time', 'label' => 'Ketepatan Waktu', 'value' => $result['time_score']],
        ['code' => 'quality', 'label' => 'Kualitas Hasil', 'value' => $result['quality_score']],
        ['code' => 'reporting', 'label' => 'Kedisiplinan Pelaporan', 'value' => $result['reporting_score']],
    ];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('teams.index') }}">Data Tim</a>
                <span class="sep">/</span>
                <span>{{ $team->code }}</span>
            </div>
            <h1 class="page-title">{{ $team->name }}</h1>
            <div class="d-flex gap-2 align-items-center flex-wrap mt-2">
                <span class="code-chip">{{ $team->code }}</span>
                @if($team->is_active)
                    <span class="status-badge status-running">Tim Aktif</span>
                @else
                    <span class="status-badge status-cancelled">Nonaktif</span>
                @endif
                <span class="badge-soft">Periode {{ $period }}</span>
            </div>
        </div>
        <div class="page-actions">
            <form method="GET" action="{{ route('teams.show', $team) }}" class="d-flex align-items-center gap-2">
                <label for="period" class="form-label mb-0">Periode</label>
                <select name="period" id="period" class="form-select form-select-sm" style="width: 110px" onchange="this.form.submit()">
                    @foreach($periods as $option)
                        <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            @if($user->isSuperAdmin())
                <a href="{{ route('teams.edit', $team) }}" class="btn btn-outline-secondary">
                    <x-icon name="pencil" :size="14" /> Edit Tim
                </a>
            @endif
        </div>
    </div>

    <div class="stat-grid is-four">
        <div class="stat-card">
            <div>
                <div class="stat-label">Kegiatan Periode Ini</div>
                <div class="stat-value">{{ number_id($result['surveys_count']) }}</div>
                <div class="stat-meta">Kegiatan ditangani</div>
            </div>
            <span class="stat-icon"><x-icon name="clipboard" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Realisasi</div>
                <div class="stat-value">{{ number_id($result['realization_total']) }}</div>
                <div class="stat-meta">dari target {{ number_id($result['target_total']) }}</div>
            </div>
            <span class="stat-icon"><x-icon name="target" :size="18" /></span>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Rata-rata Capaian</div>
                <div class="stat-value">{{ number_format($result['achievement'] ?? 0, 1, ',', '.') }}<small>%</small></div>
                <div class="stat-meta">Target dibatasi 100%</div>
            </div>
            <span class="stat-icon"><x-icon name="trending-up" :size="18" /></span>
        </div>
        <div class="stat-card is-accent">
            <div>
                <div class="stat-label">Smart Performance Score</div>
                <div class="stat-value">{{ $result['eligible'] ? number_format($result['sps'], 2, ',', '.') : '—' }}</div>
                <div class="stat-meta">{{ $result['status_label'] }}</div>
            </div>
            <span class="stat-icon"><x-icon name="award" :size="18" /></span>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Kegiatan Tim</h2>
                        <div class="panel-sub">Kegiatan yang menjadi tanggung jawab tim pada periode {{ $period }}</div>
                    </div>
                    <a href="{{ route('surveys.index', ['team_id' => $team->id, 'period' => $period]) }}" class="panel-link">Lihat semua <x-icon name="arrow-right" :size="13" /></a>
                </div>
                @if($surveys->isEmpty())
                    <x-empty icon="clipboard" title="Belum ada kegiatan" text="Tim ini belum memiliki kegiatan pada periode yang dipilih." />
                @else
                    <div class="table-wrap">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th>Kegiatan</th>
                                    <th class="num">Target</th>
                                    <th class="num">Realisasi</th>
                                    <th style="width: 140px">Capaian</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($surveys as $survey)
                                    <tr>
                                        <td>
                                            <a href="{{ route('surveys.show', $survey) }}" class="row-title">{{ $survey->name }}</a>
                                            <span class="row-sub">{{ $survey->code }}</span>
                                        </td>
                                        <td class="num">{{ number_id($survey->target, 0) }}</td>
                                        <td class="num">{{ number_id($survey->realisasi, 0) }}</td>
                                        <td><x-progress :value="$survey->progress_percent" show-label /></td>
                                        <td class="text-nowrap">{{ id_date($survey->deadline) }}</td>
                                        <td><x-status :status="$survey->display_status" :label="$survey->display_status_label" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $surveys->links() }}
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Anggota Tim</h2>
                        <div class="panel-sub">{{ $team->members->count() }} anggota terdaftar</div>
                    </div>
                </div>
                <div class="panel-body">
                    @if($team->members->isEmpty())
                        <p class="small-muted mb-0">Belum ada anggota terdaftar.</p>
                    @else
                        <div class="member-list">
                            @foreach($team->members as $member)
                                <div class="member-row">
                                    <span class="avatar avatar-sm">{{ $member->initials() }}</span>
                                    <span class="member-info">
                                        <span class="member-name d-block">{{ $member->name }}</span>
                                        <span class="member-meta">
                                            {{ $member->roleLabel() }}
                                            @if($member->pivot?->role_in_team && $member->pivot->role_in_team !== $member->roleLabel()) &middot; {{ $member->pivot->role_in_team }} @endif
                                            @if($team->leader_id === $member->id) &middot; Ketua Tim @endif
                                        </span>
                                    </span>
                                    @if($user->isSuperAdmin() && $team->leader_id !== $member->id)
                                        <form method="POST" action="{{ route('teams.members.remove', [$team, $member]) }}" data-confirm="Keluarkan {{ $member->name }} dari tim?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icon danger" title="Keluarkan dari tim">
                                                <x-icon name="user-x" :size="14" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($user->isSuperAdmin() && $availableUsers->isNotEmpty())
                        <form method="POST" action="{{ route('teams.members.add', $team) }}" class="mt-3">
                            @csrf
                            <label for="user_id" class="form-label">Tambah Anggota</label>
                            <div class="d-flex gap-2">
                                <select name="user_id" id="user_id" class="form-select form-select-sm" required>
                                    <option value="">Pilih pengguna</option>
                                    @foreach($availableUsers as $availableUser)
                                        <option value="{{ $availableUser->id }}">{{ $availableUser->name }} ({{ $availableUser->roleLabel() }})</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                    <x-icon name="user-plus" :size="13" /> Tambah
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Penilaian Kinerja</h2>
                        <div class="panel-sub">Periode {{ $period }}</div>
                    </div>
                    @if($user->isSuperAdmin())
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#teamAssessmentModal">
                            <x-icon name="award" :size="13" /> {{ $assessment ? 'Ubah Nilai' : 'Input Nilai' }}
                        </button>
                    @endif
                </div>
                <div class="panel-body">
                    @if($result['eligible'])
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="progress-big">
                                    <div class="value">{{ number_format($result['sps'], 2, ',', '.') }}</div>
                                    <div class="label">Smart Performance Score</div>
                                </div>
                            </div>
                            <x-status :status="$result['status']" :label="$result['status_label']" />
                        </div>
                        @foreach($components as $metric)
                            <div class="mb-2">
                                <div class="d-flex justify-content-between fs-12 mb-1">
                                    <span class="text-muted">
                                        {{ $metric['label'] }}
                                        <span class="badge-soft">{{ number_format(($indicators[$metric['code']]->weight ?? 0) * 100, 0) }}%</span>
                                    </span>
                                    <span class="fw-600">{{ $metric['value'] !== null ? number_format($metric['value'], 1, ',', '.') : '—' }}</span>
                                </div>
                                <x-progress :value="$metric['value'] ?? 0" />
                            </div>
                        @endforeach
                        @if(count($result['components_used']) < count($components))
                            <div class="helper-note mt-3">
                                Bobot komponen yang belum tersedia dinormalisasi ulang sehingga total bobot tetap 100%. Hal ini mencegah penilaian ganda atau nilai nol yang tidak wajar.
                            </div>
                        @endif
                    @else
                        <div class="helper-note">Tim ini belum memenuhi syarat penilaian pada periode {{ $period }}. Belum ada kegiatan dengan target dan jadwal yang dapat dinilai.</div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Informasi Tim</h2>
                </div>
                <div class="panel-body">
                    <dl class="kv-list condensed">
                        <dt>Kode Tim</dt>
                        <dd>{{ $team->code }}</dd>
                        <dt>Ketua Tim</dt>
                        <dd>{{ $team->leader?->name ?? 'Belum ditetapkan' }}</dd>
                        <dt>Jumlah Anggota</dt>
                        <dd>{{ $team->members->count() }} orang</dd>
                        <dt>Kegiatan</dt>
                        <dd>{{ $result['surveys_count'] }} kegiatan</dd>
                        <dt>Target</dt>
                        <dd>{{ number_id($result['target_total']) }}</dd>
                        <dt>Realisasi</dt>
                        <dd>{{ number_id($result['realization_total']) }}</dd>
                        <dt>Status</dt>
                        <dd>{{ $team->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                    </dl>

                    <div class="section-label mt-3">Deskripsi</div>
                    <div class="info-text">{{ $team->description ?: 'Belum ada deskripsi tim.' }}</div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Riwayat Penilaian</h2>
                </div>
                @if($team->qualityAssessments->isEmpty())
                    <x-empty icon="award" title="Belum ada penilaian" text="Penilaian kualitas dan pelaporan akan tercatat di sini." />
                @else
                    <div class="table-wrap">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th>Periode</th>
                                    <th class="num">Kualitas</th>
                                    <th class="num">Pelaporan</th>
                                    <th>Penilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($team->qualityAssessments as $history)
                                    <tr>
                                        <td>{{ $history->period }}</td>
                                        <td class="num">{{ number_format($history->quality_score, 1, ',', '.') }}</td>
                                        <td class="num">{{ number_format($history->reporting_score, 1, ',', '.') }}</td>
                                        <td>{{ $history->assessor?->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($user->isSuperAdmin())
        <div class="modal fade" id="teamAssessmentModal" tabindex="-1" aria-labelledby="teamAssessmentLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('assessments.store') }}">
                        @csrf
                        <input type="hidden" name="team_id" value="{{ $team->id }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="teamAssessmentLabel">Penilaian Kinerja Tim</h5>
                                <div class="small-muted">{{ $team->name }} &middot; Periode {{ $period }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="quality_score" class="form-label">Kualitas Hasil (0–100)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="quality_score" id="quality_score" class="form-control" value="{{ old('quality_score', $assessment?->quality_score ?? 80) }}" required>
                                </div>
                                <div class="col-6">
                                    <label for="reporting_score" class="form-label">Kedisiplinan Pelaporan (0–100)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="reporting_score" id="reporting_score" class="form-control" value="{{ old('reporting_score', $assessment?->reporting_score ?? 80) }}" required>
                                </div>
                                <div class="col-12">
                                    <label for="notes" class="form-label">Catatan Penilaian</label>
                                    <textarea name="notes" id="notes" rows="3" maxlength="2000" class="form-control">{{ old('notes', $assessment?->notes) }}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Penilaian</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
