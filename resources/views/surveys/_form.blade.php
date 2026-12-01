@php
    $isEdit = $survey->exists;
    $leaderMap = $teams->mapWithKeys(fn ($team) => [$team->id => $team->leader_id])->toJson();
@endphp

<form method="POST" action="{{ $isEdit ? route('surveys.update', $survey) : route('surveys.store') }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head">
                    <h2>Informasi Kegiatan</h2>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="code" class="form-label">Kode Survei <span class="req">*</span></label>
                            <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $survey->code) }}" placeholder="contoh: SUSENAS-2026-03" maxlength="50" required>
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-7">
                            <label for="name" class="form-label">Nama Survei <span class="req">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $survey->name) }}" placeholder="Nama lengkap kegiatan survei" maxlength="180" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="category" class="form-label">Jenis Kegiatan <span class="req">*</span></label>
                            <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
                                @foreach(\App\Models\Survey::CATEGORIES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category', $survey->category) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="period" class="form-label">Periode / Tahun <span class="req">*</span></label>
                            <select name="period" id="period" class="form-select @error('period') is-invalid @enderror" required>
                                @php
                                    $periodOptions = $periods->push(now()->year)->push(now()->year + 1)->unique()->sortDesc();
                                @endphp
                                @foreach($periodOptions as $option)
                                    <option value="{{ $option }}" @selected((int) old('period', $survey->period) === (int) $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                            @error('period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Deskripsi Kegiatan</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="3000" placeholder="Penjelasan singkat mengenai kegiatan survei">{{ old('description', $survey->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Target dan Indikator</h2>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="target" class="form-label">Target <span class="req">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control @error('target') is-invalid @enderror" id="target" name="target" value="{{ old('target', $survey->target) }}" required>
                            @error('target')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="unit" class="form-label">Satuan Target <span class="req">*</span></label>
                            <input type="text" class="form-control @error('unit') is-invalid @enderror" id="unit" name="unit" value="{{ old('unit', $survey->unit) }}" list="unit-options" maxlength="40" required>
                            <datalist id="unit-options">
                                <option value="Rumah Tangga">
                                <option value="Responden">
                                <option value="Desa/Kelurahan">
                                <option value="Usaha">
                                <option value="Dokumen">
                            </datalist>
                            @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @if(! $isEdit)
                            <div class="col-md-4">
                                <label for="initial_realisasi" class="form-label">Realisasi Awal</label>
                                <input type="number" step="0.01" min="0" class="form-control @error('initial_realisasi') is-invalid @enderror" id="initial_realisasi" name="initial_realisasi" value="{{ old('initial_realisasi', 0) }}">
                                <div class="form-text">Opsional, untuk kegiatan yang sudah berjalan.</div>
                                @error('initial_realisasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif
                        <div class="col-12">
                            <label for="indicator" class="form-label">Indikator Keberhasilan</label>
                            <textarea class="form-control @error('indicator') is-invalid @enderror" id="indicator" name="indicator" rows="2" maxlength="2000" placeholder="Contoh: Jumlah rumah tangga sampel yang selesai didata dan lolos validasi">{{ old('indicator', $survey->indicator) }}</textarea>
                            @error('indicator')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Jadwal dan Status</h2>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="start_date" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" value="{{ old('start_date', $survey->start_date?->format('Y-m-d')) }}">
                            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="deadline" class="form-label">Deadline</label>
                            <input type="date" class="form-control @error('deadline') is-invalid @enderror" id="deadline" name="deadline" value="{{ old('deadline', $survey->deadline?->format('Y-m-d')) }}">
                            @error('deadline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status Kegiatan <span class="req">*</span></label>
                            <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="planned" @selected(old('status', $survey->status) === 'planned')>Direncanakan</option>
                                <option value="running" @selected(old('status', $survey->status) === 'running')>Berjalan</option>
                                <option value="completed" @selected(old('status', $survey->status) === 'completed')>Selesai</option>
                                <option value="cancelled" @selected(old('status', $survey->status) === 'cancelled')>Dibatalkan</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="progress_notes" class="form-label">Catatan Perkembangan</label>
                            <textarea class="form-control @error('progress_notes') is-invalid @enderror" id="progress_notes" name="progress_notes" rows="3" maxlength="2000" placeholder="Kendala, tindak lanjut, atau informasi penting lainnya">{{ old('progress_notes', $survey->progress_notes) }}</textarea>
                            @error('progress_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head">
                    <h2>Tim Pelaksana</h2>
                </div>
                <div class="panel-body">
                    <div class="mb-3">
                        <label for="team_id" class="form-label">Tim Penanggung Jawab <span class="req">*</span></label>
                        <select name="team_id" id="team_id" class="form-select @error('team_id') is-invalid @enderror" data-leaders='{{ $leaderMap }}' required>
                            <option value="">Pilih tim</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}" @selected((int) old('team_id', $survey->team_id) === $team->id)>{{ $team->name }}</option>
                            @endforeach
                        </select>
                        @error('team_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="leader_id" class="form-label">Ketua Tim</label>
                        <select name="leader_id" id="leader_id" class="form-select @error('leader_id') is-invalid @enderror">
                            <option value="">Ikuti ketua tim penanggung jawab</option>
                            @foreach($leaders as $leader)
                                <option value="{{ $leader->id }}" @selected((int) old('leader_id', $survey->leader_id) === $leader->id)>{{ $leader->name }}</option>
                            @endforeach
                        </select>
                        @error('leader_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <span class="form-label d-block">Tim Pendukung</span>
                        <div class="border rounded p-2" style="max-height: 190px; overflow-y: auto;">
                            @foreach($teams as $team)
                                <div class="form-check py-1">
                                    <input class="form-check-input" type="checkbox" name="supporting_teams[]" value="{{ $team->id }}" id="supporting_{{ $team->id }}"
                                        @checked(in_array($team->id, old('supporting_teams', $supportingIds)))>
                                    <label class="form-check-label" for="supporting_{{ $team->id }}">{{ $team->name }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-text">Tim pendukung ikut terlibat dalam pelaksanaan dan penilaian kegiatan.</div>
                    </div>

                    @if($isEdit)
                        <div class="helper-note mt-3">
                            <strong>Realisasi saat ini:</strong> {{ number_id($survey->realisasi, 2) }} {{ $survey->unit }}
                            ({{ percent_id($survey->progress_percent) }}). Tambahkan realisasi melalui halaman detail agar riwayat perubahan tercatat.
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <button type="submit" class="btn btn-primary w-100 justify-content-center">
                        <x-icon name="save" :size="15" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kegiatan' }}
                    </button>
                    <a href="{{ $isEdit ? route('surveys.show', $survey) : route('surveys.index') }}" class="btn btn-outline-secondary w-100 justify-content-center mt-2">Batal</a>
                </div>
            </div>

            @if($isEdit)
                <div class="panel">
                    <div class="panel-body">
                        <div class="section-label text-danger">Zona Berbahaya</div>
                        <p class="small-muted mb-2">Menghapus kegiatan akan menghapus seluruh riwayat realisasinya.</p>
                        <button type="button" class="btn btn-outline-danger btn-sm w-100 justify-content-center"
                            onclick="if (confirm('Hapus kegiatan {{ $survey->name }}? Tindakan ini tidak dapat dibatalkan.')) { document.getElementById('delete-survey-form').submit(); }">
                            <x-icon name="trash" :size="14" /> Hapus Kegiatan
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</form>

@if($isEdit)
    <form id="delete-survey-form" method="POST" action="{{ route('surveys.destroy', $survey) }}" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endif
