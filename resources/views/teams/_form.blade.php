@php
    $isEdit = $team->exists;
@endphp

<form method="POST" action="{{ $isEdit ? route('teams.update', $team) : route('teams.store') }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="detail-grid">
        <div class="panel">
            <div class="panel-head">
                <h2>Informasi Tim</h2>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="code" class="form-label">Kode Tim <span class="req">*</span></label>
                        <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $team->code) }}" maxlength="20" placeholder="contoh: TSS" required>
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label for="name" class="form-label">Nama Tim <span class="req">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $team->name) }}" maxlength="120" placeholder="Nama lengkap tim" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="leader_id" class="form-label">Ketua Tim</label>
                        <select name="leader_id" id="leader_id" class="form-select @error('leader_id') is-invalid @enderror">
                            <option value="">Belum ditetapkan</option>
                            @foreach($leaders as $leader)
                                <option value="{{ $leader->id }}" @selected((int) old('leader_id', $team->leader_id) === $leader->id)>{{ $leader->name }} @if($leader->jabatan) — {{ $leader->jabatan }} @endif</option>
                            @endforeach
                        </select>
                        @error('leader_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Deskripsi Tugas</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" maxlength="1000" placeholder="Uraian singkat tanggung jawab tim">{{ old('description', $team->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $team->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Tim aktif dan diikutsertakan dalam penilaian kinerja</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-body">
                    <button type="submit" class="btn btn-primary w-100 justify-content-center">
                        <x-icon name="save" :size="15" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tim' }}
                    </button>
                    <a href="{{ $isEdit ? route('teams.show', $team) : route('teams.index') }}" class="btn btn-outline-secondary w-100 justify-content-center mt-2">Batal</a>
                </div>
            </div>
            <div class="panel">
                <div class="panel-head">
                    <h2>Anggota Tim</h2>
                </div>
                <div class="panel-body">
                    <p class="small-muted mb-0">Keanggotaan tim dikelola melalui halaman detail tim setelah data tim disimpan.</p>
                </div>
            </div>
            @if($isEdit)
                <div class="panel">
                    <div class="panel-body">
                        <div class="section-label text-danger">Zona Berbahaya</div>
                        <p class="small-muted mb-2">Tim yang masih memiliki kegiatan survei tidak dapat dihapus.</p>
                        <form method="POST" action="{{ route('teams.destroy', $team) }}" data-confirm="Hapus tim {{ $team->name }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 justify-content-center">
                                <x-icon name="trash" :size="14" /> Hapus Tim
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</form>
