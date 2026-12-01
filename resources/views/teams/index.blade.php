@extends('layouts.app')

@section('title', 'Data Tim')
@section('topbar', 'Data Tim')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Data Tim</h1>
            <p class="page-subtitle">Daftar tim pelaksana survei beserta capaian dan nilai kinerjanya.</p>
        </div>
        <div class="page-actions">
            <form method="GET" action="{{ route('teams.index') }}" class="d-flex align-items-center gap-2">
                <label for="period" class="form-label mb-0">Periode</label>
                <select name="period" id="period" class="form-select form-select-sm" style="width: 110px" onchange="this.form.submit()">
                    @foreach($periods as $option)
                        <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('teams.create') }}" class="btn btn-primary">
                    <x-icon name="plus" :size="15" /> Tambah Tim
                </a>
            @endif
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Tim</h2>
                <div class="panel-sub">Data periode {{ $period }}</div>
            </div>
            <span class="badge-soft">{{ $teams->count() }} tim</span>
        </div>

        @if($teams->isEmpty())
            <x-empty icon="users" title="Belum ada tim" text="Tambahkan tim pelaksana untuk mulai mengelola kegiatan survei." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Nama Tim</th>
                            <th>Ketua Tim</th>
                            <th class="center">Anggota</th>
                            <th class="num">Kegiatan</th>
                            <th class="num">Target</th>
                            <th class="num">Realisasi</th>
                            <th style="width: 150px">Capaian</th>
                            <th style="width: 120px">Nilai SPS</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($teams as $team)
                            @php
                                $score = $scores->get($team->id);
                                $target = (float) $team->period_target;
                                $realisasi = min((float) $team->period_realisasi, $target);
                                $percent = $target > 0 ? round(($realisasi / $target) * 100, 2) : 0;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('teams.show', [$team, 'period' => $period]) }}" class="row-title">{{ $team->name }}</a>
                                    <span class="row-sub">{{ $team->code }} @if(! $team->is_active) &middot; Nonaktif @endif</span>
                                </td>
                                <td>{{ $team->leader?->name ?? 'Belum ditetapkan' }}</td>
                                <td class="center">{{ $team->members_count }}</td>
                                <td class="num">{{ $team->period_surveys_count }}</td>
                                <td class="num">{{ number_id($target, 0) }}</td>
                                <td class="num">{{ number_id($realisasi, 0) }}</td>
                                <td>
                                    @if($target > 0)
                                        <x-progress :value="$percent" show-label />
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($score && $score['eligible'])
                                        <div class="fw-600">{{ number_format($score['sps'], 2, ',', '.') }}</div>
                                        <div class="row-sub">{{ $score['status_label'] }}</div>
                                    @else
                                        <span class="badge-soft">Belum dinilai</span>
                                    @endif
                                </td>
                                <td class="cell-actions">
                                    <a href="{{ route('teams.show', [$team, 'period' => $period]) }}" class="btn-icon" title="Detail tim">
                                        <x-icon name="eye" :size="15" />
                                    </a>
                                    @if(auth()->user()->isSuperAdmin())
                                        <a href="{{ route('teams.edit', $team) }}" class="btn-icon" title="Edit tim">
                                            <x-icon name="pencil" :size="14" />
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="helper-note mt-3">
        <strong>Catatan:</strong> Nilai Smart Performance Score hanya ditampilkan untuk tim yang telah memiliki kegiatan dengan target dan data penilaian yang memadai. Tim tanpa data tidak dianggap berkinerja nol.
    </div>
@endsection
