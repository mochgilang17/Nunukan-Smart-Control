@php
    $isEdit = $user->exists;
@endphp

<form method="POST" action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="detail-grid">
        <div>
            <div class="panel">
                <div class="panel-head">
                    <h2>Informasi Akun</h2>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="name" class="form-label">Nama Lengkap <span class="req">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="username" class="form-label">Username <span class="req">*</span></label>
                            <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username', $user->username) }}" maxlength="50" placeholder="contoh: operator.sosial" required>
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Email <span class="req">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">
                                Kata Sandi @if(! $isEdit)<span class="req">*</span>@endif
                            </label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                            <div class="form-text">{{ $isEdit ? 'Biarkan kosong bila tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi @if(! $isEdit)<span class="req">*</span>@endif</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Peran dan Penempatan</h2>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label">Peran <span class="req">*</span></label>
                            <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required {{ $isEdit && $user->id === auth()->id() ? 'disabled' : '' }}>
                                @foreach($roles as $key => $label)
                                    <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($isEdit && $user->id === auth()->id())
                                <input type="hidden" name="role" value="{{ $user->role }}">
                                <div class="form-text">Peran akun sendiri tidak dapat diturunkan.</div>
                            @endif
                            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="team_id" class="form-label">Tim</label>
                            <select name="team_id" id="team_id" class="form-select @error('team_id') is-invalid @enderror">
                                <option value="">Tanpa tim</option>
                                @foreach($teams as $team)
                                    <option value="{{ $team->id }}" @selected((int) old('team_id', $user->team_id) === $team->id)>{{ $team->name }}</option>
                                @endforeach
                            </select>
                            @error('team_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="jabatan" class="form-label">Jabatan</label>
                            <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" maxlength="100">
                            @error('jabatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Telepon</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="25">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active ?? true))>
                                <label class="form-check-label" for="is_active">Akun aktif dan dapat masuk ke aplikasi</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-body">
                    <button type="submit" class="btn btn-primary w-100 justify-content-center">
                        <x-icon name="save" :size="15" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                    </button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary w-100 justify-content-center mt-2">Batal</a>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Hak Akses Peran</h2>
                </div>
                <div class="panel-body">
                    <div class="mb-3">
                        <div class="section-label mb-1">Super Admin</div>
                        <p class="small-muted mb-0">Mengelola seluruh data, pengguna, tim, survei, target, deadline, dan indikator penilaian.</p>
                    </div>
                    <div class="mb-3">
                        <div class="section-label mb-1">Kepala BPS</div>
                        <p class="small-muted mb-0">Melihat seluruh dashboard, kegiatan survei, ranking tim, laporan, dan evaluasi tanpa mengubah data operasional.</p>
                    </div>
                    <div class="mb-3">
                        <div class="section-label mb-1">Ketua Tim</div>
                        <p class="small-muted mb-0">Memantau kegiatan timnya, memperbarui realisasi, mengisi laporan perkembangan, dan melihat penilaian tim.</p>
                    </div>
                    <div>
                        <div class="section-label mb-1">Operator</div>
                        <p class="small-muted mb-0">Memperbarui realisasi sesuai penugasan, mengisi laporan kegiatan, serta melihat target dan progres pekerjaan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
