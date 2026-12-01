@extends('layouts.app')

@section('title', $survey->code)
@section('topbar', 'Detail Survei')

@php
    $user = auth()->user();
    $canUpdate = $survey->canBeUpdatedBy($user) && ! in_array($survey->status, [\App\Models\Survey::STATUS_CANCELLED], true);
    $progressTone = $survey->display_status === 'late' ? 'danger' : ($survey->progress_percent >= 100 ? 'success' : null);
    $duration = ($survey->start_date && $survey->deadline)
        ? max(1, (int) $survey->start_date->diffInDays($survey->deadline))
        : null;
    $indicatorMap = $indicators->keyBy('code');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('surveys.index') }}">Monitoring Survei</a>
                <span class="sep">/</span>
                <span>{{ $survey->code }}</span>
            </div>
            <h1 class="page-title">{{ $survey->name }}</h1>
            <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                <span class="code-chip">{{ $survey->code }}</span>
                <x-status :status="$survey->display_status" :label="$survey->display_status_label" />
                <span class="badge-soft">{{ \App\Models\Survey::CATEGORIES[$survey->category] ?? $survey->category }}</span>
                <span class="badge-soft">Periode {{ $survey->period }}</span>
            </div>
        </div>
        <div class="page-actions">
            @if($canUpdate && $survey->status !== \App\Models\Survey::STATUS_COMPLETED)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#realizationModal">
                    <x-icon name="plus" :size="15" /> Tambah Realisasi
                </button>
            @endif
            @if($canUpdate && ! $user->isOperator() && ! in_array($survey->status, [\App\Models\Survey::STATUS_COMPLETED], true))
                <form method="POST" action="{{ route('surveys.complete', $survey) }}" data-confirm="Tandai kegiatan ini sebagai selesai?">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        <x-icon name="check" :size="15" /> Tandai Selesai
                    </button>
                </form>
            @endif
            @if($user->isSuperAdmin() && $survey->status === \App\Models\Survey::STATUS_COMPLETED)
                <form method="POST" action="{{ route('surveys.reopen', $survey) }}" data-confirm="Buka kembali kegiatan ini agar dapat diperbarui?">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">Buka Kembali</button>
                </form>
            @endif
            @if($user->isSuperAdmin())
                <a href="{{ route('surveys.edit', $survey) }}" class="btn btn-outline-secondary">
                    <x-icon name="pencil" :size="14" /> Edit
                </a>
            @endif
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Progres dan Capaian</h2>
                        <div class="panel-sub">Realisasi terhadap target kegiatan</div>
                    </div>
                    <span class="small-muted">Diperbarui {{ $survey->updated_at->diffForHumans() }}</span>
                </div>
                <div class="panel-body">
                    <div class="progress-callout mb-0">
                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                            <div>
                                <div class="big-value">{{ number_format($survey->progress_percent, 1, ',', '.') }}%</div>
                                <div class="caption">Capaian Realisasi</div>
                            </div>
                            @if($survey->expected_percent !== null)
                                <div class="text-end">
                                    <div class="small-muted mb-1">Progres sesuai jadwal</div>
                                    <div class="fw-650">{{ percent_id($survey->expected_percent) }}</div>
                                </div>
                            @endif
                        </div>
                        <x-progress :value="$survey->progress_percent" :tone="$progressTone" class="progress-lg mt-3" />

                        <div class="metric-inline">
                            <div class="metric">
                                <div class="label">Target</div>
                                <div class="value">{{ number_id($survey->target, 0) }} <small class="text-muted">{{ $survey->unit }}</small></div>
                            </div>
                            <div class="metric">
                                <div class="label">Realisasi</div>
                                <div class="value">{{ number_id($survey->realisasi, 0) }} <small class="text-muted">{{ $survey->unit }}</small></div>
                            </div>
                            <div class="metric">
                                <div class="label">Sisa Target</div>
                                <div class="value">{{ number_id($survey->remaining_target, 0) }}</div>
                            </div>
                            <div class="metric">
                                <div class="label">Deadline</div>
                                <div class="value">{{ id_date($survey->deadline) }}</div>
                            </div>
                        </div>

                        @if($survey->start_date || $survey->deadline)
                            <div class="date-track">
                                <span class="date-label">Mulai <strong>{{ id_date($survey->start_date) }}</strong></span>
                                <span class="track-line"></span>
                                <span class="date-label text-end">Deadline <strong>{{ id_date($survey->deadline) }}</strong></span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Deskripsi dan Indikator</h2>
                </div>
                <div class="panel-body">
                    <div class="section-label">Deskripsi Kegiatan</div>
                    <div class="info-text mb-3">{!! nl2br(e($survey->description ?: 'Belum ada deskripsi kegiatan.')) !!}</div>
                    <div class="section-label">Indikator Keberhasilan</div>
                    <div class="info-text">{!! nl2br(e($survey->indicator ?: 'Belum ada indikator keberhasilan.')) !!}</div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Riwayat Realisasi</h2>
                        <div class="panel-sub">{{ $survey->realizations->count() }} pencatatan realisasi</div>
                    </div>
                    @if($canUpdate && $survey->status !== \App\Models\Survey::STATUS_COMPLETED)
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#realizationModal">
                            <x-icon name="plus" :size="13" /> Catat Realisasi
                        </button>
                    @endif
                </div>
                @if($survey->realizations->isEmpty())
                    <x-empty icon="trending-up" title="Belum ada realisasi" text="Realisasi yang dicatat akan muncul di sini beserta riwayat perubahannya." />
                @else
                    <div class="table-wrap">
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th class="num">Penambahan</th>
                                    <th class="num">Total Realisasi</th>
                                    <th>Dicatat Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($survey->realizations as $realization)
                                    <tr>
                                        <td class="text-nowrap">{{ id_date($realization->realization_date) }}</td>
                                        <td class="num {{ $realization->value < 0 ? 'text-danger' : '' }}">
                                            {{ $realization->value > 0 ? '+' : '' }}{{ number_id($realization->value, 2) }}
                                        </td>
                                        <td class="num fw-600">{{ number_id($realization->new_total, 2) }}</td>
                                        <td>
                                            <span class="d-block">{{ $realization->user?->name ?? $realization->team?->name ?? 'Sistem' }}</span>
                                            <span class="row-sub">{{ $realization->team?->name }}</span>
                                        </td>
                                        <td class="muted-cell">{{ $realization->notes ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Catatan Perkembangan</h2>
                </div>
                <div class="panel-body">
                    @if($canUpdate)
                        <form method="POST" action="{{ route('surveys.notes', $survey) }}">
                            @csrf
                            @method('PATCH')
                            <textarea class="form-control mb-2" name="progress_notes" rows="4" maxlength="2000" placeholder="Tuliskan kendala, tindak lanjut, atau informasi perkembangan kegiatan...">{{ old('progress_notes', $survey->progress_notes) }}</textarea>
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="small-muted">Catatan akan tersimpan pada riwayat aktivitas.</span>
                                <button type="submit" class="btn btn-outline-primary btn-sm">
                                    <x-icon name="save" :size="13" /> Simpan Catatan
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="info-text">{!! nl2br(e($survey->progress_notes ?: 'Belum ada catatan perkembangan.')) !!}</div>
                    @endif
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head">
                    <h2>Informasi Kegiatan</h2>
                </div>
                <div class="panel-body">
                    <dl class="kv-list condensed">
                        <dt>Kode</dt>
                        <dd><span class="code-chip">{{ $survey->code }}</span></dd>
                        <dt>Tim</dt>
                        <dd>{{ $survey->team?->name ?? '-' }}</dd>
                        <dt>Ketua Tim</dt>
                        <dd>{{ $survey->leader?->name ?? ($survey->team?->leader?->name ?? '-') }}</dd>
                        <dt>Jenis</dt>
                        <dd>{{ \App\Models\Survey::CATEGORIES[$survey->category] ?? $survey->category }}</dd>
                        <dt>Periode</dt>
                        <dd>{{ $survey->period }}</dd>
                        <dt>Target</dt>
                        <dd>{{ number_id($survey->target, 2) }} {{ $survey->unit }}</dd>
                        <dt>Realisasi</dt>
                        <dd>{{ number_id($survey->realisasi, 2) }} {{ $survey->unit }}</dd>
                        <dt>Tanggal Mulai</dt>
                        <dd>{{ id_date($survey->start_date) }}</dd>
                        <dt>Deadline</dt>
                        <dd>
                            {{ id_date($survey->deadline) }}
                            @if($survey->days_remaining !== null)
                                <div class="row-sub {{ $survey->is_overdue ? 'text-danger' : '' }}">
                                    @if($survey->is_overdue)
                                        {{ abs($survey->days_remaining) }} hari melewati deadline
                                    @elseif($survey->status !== 'completed')
                                        {{ $survey->days_remaining }} hari tersisa
                                    @endif
                                </div>
                            @endif
                        </dd>
                        <dt>Durasi</dt>
                        <dd>{{ $duration ? $duration.' hari' : '-' }}</dd>
                        <dt>Status</dt>
                        <dd><x-status :status="$survey->display_status" :label="$survey->display_status_label" /></dd>
                        <dt>Selesai Pada</dt>
                        <dd>{{ $survey->completed_at ? id_date($survey->completed_at) : '-' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Penilaian Tim</h2>
                        <div class="panel-sub">{{ $survey->team?->name ?? 'Tanpa tim' }}</div>
                    </div>
                    @if($user->isSuperAdmin() && $survey->team)
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assessmentModal">
                            <x-icon name="award" :size="13" /> Nilai
                        </button>
                    @endif
                </div>
                <div class="panel-body">
                    @if($teamScore && $teamScore['eligible'])
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="progress-big">
                                    <div class="value" style="font-size: 30px">{{ number_format($teamScore['sps'], 2, ',', '.') }}</div>
                                    <div class="label">Smart Performance Score</div>
                                </div>
                            </div>
                            <x-status :status="$teamScore['status']" :label="$teamScore['status_label']" />
                        </div>

                        <div class="mt-3">
                            @php
                                $components = [
                                    ['code' => 'target', 'label' => 'Pencapaian Target', 'value' => $teamScore['target_score']],
                                    ['code' => 'time', 'label' => 'Ketepatan Waktu', 'value' => $teamScore['time_score']],
                                    ['code' => 'quality', 'label' => 'Kualitas Hasil', 'value' => $teamScore['quality_score']],
                                    ['code' => 'reporting', 'label' => 'Kedisiplinan Pelaporan', 'value' => $teamScore['reporting_score']],
                                ];
                            @endphp
                            @foreach($components as $metric)
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between fs-12 mb-1">
                                        <span class="text-muted">
                                            {{ $metric['label'] }}
                                            <span class="badge-soft">{{ number_format(($indicatorMap[$metric['code']]->weight ?? 0) * 100, 0) }}%</span>
                                        </span>
                                        <span class="fw-600">{{ $metric['value'] !== null ? number_format($metric['value'], 1, ',', '.') : '—' }}</span>
                                    </div>
                                    <x-progress :value="$metric['value'] ?? 0" />
                                </div>
                            @endforeach
                        </div>

                        @if($assessment)
                            <div class="helper-note mt-3">
                                Penilaian kualitas dan pelaporan periode {{ $assessment->period }} oleh {{ $assessment->assessor?->name ?? 'administrator' }}.
                                @if($assessment->notes)
                                    <div class="mt-1">{{ $assessment->notes }}</div>
                                @endif
                            </div>
                        @else
                            <div class="helper-note mt-3">Nilai kualitas dan kedisiplinan pelaporan belum diisi. Perhitungan SPS sementara memakai komponen yang tersedia.</div>
                        @endif
                    @else
                        <div class="helper-note">Tim ini belum memenuhi syarat penilaian pada periode {{ $survey->period }}. Pastikan target, jadwal, dan realisasi telah tersedia.</div>
                    @endif
                </div>
                <div class="panel-foot">
                    @if($survey->team)
                        <a href="{{ route('teams.show', $survey->team) }}" class="btn-link">Lihat detail tim</a>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Tim Pelaksana</h2>
                </div>
                <div class="panel-body">
                    <div class="member-row">
                        <span class="avatar avatar-sm">{{ $survey->team?->code ?: 'TM' }}</span>
                        <span class="member-info">
                            <span class="member-name d-block">{{ $survey->team?->name ?? 'Tanpa tim' }}</span>
                            <span class="member-meta">Tim penanggung jawab</span>
                        </span>
                    </div>
                    <div class="member-row">
                        <span class="avatar avatar-sm">{{ $survey->leader?->initials() ?? 'KT' }}</span>
                        <span class="member-info">
                            <span class="member-name d-block">{{ $survey->leader?->name ?? 'Belum ditetapkan' }}</span>
                            <span class="member-meta">Ketua tim pelaksana</span>
                        </span>
                    </div>

                    @if($survey->assignments->isNotEmpty())
                        <div class="section-label mt-3">Tim Pendukung</div>
                        @foreach($survey->assignments as $assignment)
                            <div class="member-row">
                                <span class="avatar avatar-sm">{{ $assignment->team?->code ?: 'TP' }}</span>
                                <span class="member-info">
                                    <span class="member-name d-block">{{ $assignment->team?->name }}</span>
                                    <span class="member-meta">{{ $assignment->notes ?: 'Tim pendukung' }}</span>
                                </span>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal realisasi --}}
    @if($canUpdate)
        <div class="modal fade" id="realizationModal" tabindex="-1" aria-labelledby="realizationModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('surveys.realization', $survey) }}">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="realizationModalLabel">Catat Realisasi</h5>
                                <div class="small-muted">{{ $survey->name }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="helper-note mb-3">
                                Realisasi saat ini <strong>{{ number_id($survey->realisasi, 2) }} {{ $survey->unit }}</strong>
                                dari target <strong>{{ number_id($survey->target, 2) }} {{ $survey->unit }}</strong>.
                            </div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="value" class="form-label">Jumlah Realisasi <span class="req">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0.01" class="form-control" id="value" name="value" required>
                                        <span class="input-group-text">{{ $survey->unit }}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label for="realization_date" class="form-label">Tanggal <span class="req">*</span></label>
                                    <input type="date" class="form-control" id="realization_date" name="realization_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-12">
                                    <label for="notes" class="form-label">Catatan</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="1000" placeholder="Keterangan singkat pencatatan realisasi"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">
                                <x-icon name="save" :size="14" /> Simpan Realisasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal penilaian --}}
    @if($user->isSuperAdmin() && $survey->team)
        <div class="modal fade" id="assessmentModal" tabindex="-1" aria-labelledby="assessmentModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('assessments.store') }}">
                        @csrf
                        <input type="hidden" name="team_id" value="{{ $survey->team->id }}">
                        <input type="hidden" name="period" value="{{ $survey->period }}">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="assessmentModalLabel">Penilaian Kinerja Tim</h5>
                                <div class="small-muted">{{ $survey->team->name }} &middot; Periode {{ $survey->period }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="quality_score" class="form-label">Kualitas Hasil (0–100)</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="quality_score" name="quality_score" value="{{ old('quality_score', $assessment?->quality_score ?? 80) }}" required>
                                </div>
                                <div class="col-6">
                                    <label for="reporting_score" class="form-label">Kedisiplinan Pelaporan (0–100)</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="reporting_score" name="reporting_score" value="{{ old('reporting_score', $assessment?->reporting_score ?? 80) }}" required>
                                </div>
                                <div class="col-12">
                                    <label for="assessment_notes" class="form-label">Catatan Penilaian</label>
                                    <textarea class="form-control" id="assessment_notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $assessment?->notes) }}</textarea>
                                </div>
                            </div>
                            <div class="helper-note mt-3">Nilai kualitas dan pelaporan berlaku untuk seluruh kegiatan tim pada periode tersebut.</div>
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
