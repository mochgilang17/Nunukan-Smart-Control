@extends('layouts.app')

@section('title', 'Pengaturan')
@section('topbar', 'Pengaturan')

@php
    $user = auth()->user();
    $isAdmin = $user->isSuperAdmin();
    $tabs = [
        ['key' => 'profil', 'label' => 'Profil Saya', 'icon' => 'user-cog'],
        ['key' => 'keamanan', 'label' => 'Keamanan', 'icon' => 'lock'],
    ];
    if ($isAdmin) {
        $tabs[] = ['key' => 'bobot', 'label' => 'Bobot Penilaian', 'icon' => 'target'];
        $tabs[] = ['key' => 'penilaian', 'label' => 'Penilaian Kualitas', 'icon' => 'award'];
        $tabs[] = ['key' => 'import', 'label' => 'Import Data', 'icon' => 'upload'];
        $tabs[] = ['key' => 'sistem', 'label' => 'Informasi Sistem', 'icon' => 'info'];
    }
    $importResult = session('import_result');
    $weightTotal = $indicators->sum(fn ($indicator) => (float) old('weights.'.$indicator->code, $indicator->weightPercent()));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Pengaturan</h1>
            <p class="page-subtitle">Kelola profil, keamanan akun, dan konfigurasi penilaian aplikasi.</p>
        </div>
        <div class="page-actions">
            <span class="badge-soft">{{ $user->roleLabel() }}</span>
        </div>
    </div>

    <div class="tab-nav" role="tablist">
        @foreach($tabs as $item)
            <a href="{{ route('settings.index', ['tab' => $item['key']] + ($item['key'] === 'penilaian' ? ['period' => $period] : [])) }}"
               class="tab-link {{ $tab === $item['key'] ? 'active' : '' }}">
                <x-icon :name="$item['icon']" :size="14" /> {{ $item['label'] }}
            </a>
        @endforeach
    </div>

    @if($tab === 'profil')
        <div class="detail-grid">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Profil Saya</h2>
                        <div class="panel-sub">Informasi ini tampil pada aktivitas dan catatan aplikasi.</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('settings.profile') }}">
                    @csrf
                    @method('PATCH')
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="d-flex align-items-center gap-3 pb-2">
                                    <span class="avatar" style="width: 46px; height: 46px; font-size: 15px;">{{ $user->initials() }}</span>
                                    <div>
                                        <div class="fw-600">{{ $user->name }}</div>
                                        <div class="small-muted">{{ $user->roleLabel() }}{{ $user->team ? ' · '.$user->team->name : '' }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <label for="name" class="form-label">Nama Lengkap <span class="req">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" value="{{ $user->username }}" readonly>
                                <div class="form-text">Username hanya dapat diubah oleh Super Admin.</div>
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label">Email <span class="req">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                        </div>
                    </div>
                    <div class="panel-foot d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <x-icon name="save" :size="14" /> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <div class="panel">
                    <div class="panel-head">
                        <h2>Ringkasan Akun</h2>
                    </div>
                    <div class="panel-body">
                        <dl class="meta-list">
                            <div><dt>Peran</dt><dd>{{ $user->roleLabel() }}</dd></div>
                            <div><dt>Tim</dt><dd>{{ $user->team?->name ?? 'Tidak terikat tim' }}</dd></div>
                            <div><dt>Status</dt><dd>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
                            <div><dt>Terakhir masuk</dt><dd>{{ $user->last_login_at ? id_datetime($user->last_login_at) : 'Belum pernah' }}</dd></div>
                            <div><dt>Bergabung</dt><dd>{{ id_date($user->created_at) }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="helper-note">
                    Perubahan nama akan tercermin pada riwayat aktivitas dan catatan yang dibuat setelah perubahan disimpan.
                </div>
            </div>
        </div>
    @elseif($tab === 'keamanan')
        <div class="detail-grid">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Ubah Kata Sandi</h2>
                        <div class="panel-sub">Gunakan kata sandi yang kuat dan tidak dipakai di layanan lain.</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('settings.password') }}">
                    @csrf
                    @method('PATCH')
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="current_password" class="form-label">Kata Sandi Saat Ini <span class="req">*</span></label>
                                <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" required autocomplete="current-password">
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Kata Sandi Baru <span class="req">*</span></label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" required autocomplete="new-password">
                                <div class="form-text">Minimal 8 karakter.</div>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru <span class="req">*</span></label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                    <div class="panel-foot d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <x-icon name="lock" :size="14" /> Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <div class="panel">
                    <div class="panel-head">
                        <h2>Catatan Keamanan</h2>
                    </div>
                    <div class="panel-body">
                        <ul class="clean-list">
                            <li>Setelah kata sandi diubah, gunakan kata sandi baru pada sesi berikutnya.</li>
                            <li>Jangan membagikan kata sandi kepada pengguna lain.</li>
                            <li>Akun yang tidak aktif otomatis ditolak saat proses masuk.</li>
                            <li>Setiap perubahan penting dicatat pada riwayat aktivitas.</li>
                        </ul>
                    </div>
                </div>

                <div class="helper-note">
                    Bila kata sandi tidak dapat diubah karena lupa kata sandi lama, hubungi Super Admin untuk melakukan reset kata sandi.
                </div>
            </div>
        </div>
    @elseif($tab === 'bobot')
        <div class="detail-grid">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Bobot Smart Performance Score</h2>
                        <div class="panel-sub">Total seluruh bobot harus tepat 100%.</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('settings.weights') }}">
                    @csrf
                    @method('PUT')
                    <div class="panel-body">
                        @foreach($indicators as $indicator)
                            <div class="weight-row">
                                <div class="weight-row-main">
                                    <div class="fw-600">{{ $indicator->name }}</div>
                                    <div class="small-muted">{{ $indicator->description }}</div>
                                    <span class="code-chip mt-1">{{ $indicator->code }}</span>
                                </div>
                                <div class="weight-row-input">
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" min="0" max="100"
                                               name="weights[{{ $indicator->code }}]"
                                               id="weight_{{ $indicator->code }}"
                                               class="form-control weight-input @error('weights') is-invalid @enderror"
                                               value="{{ old('weights.'.$indicator->code, $indicator->weightPercent()) }}"
                                               required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="panel-foot d-flex justify-content-between align-items-center">
                        <div class="weight-total">
                            Total: <strong id="weightTotal">{{ number_format($weightTotal, 2, ',', '.') }}%</strong>
                            <span id="weightWarning" class="text-danger d-none"> (harus 100%)</span>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <x-icon name="save" :size="14" /> Simpan Bobot
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <div class="panel">
                    <div class="panel-head">
                        <h2>Rumus Penilaian</h2>
                    </div>
                    <div class="panel-body">
                        <div class="formula-card">
                            SPS = (Target × 50%) + (Waktu × 25%) + (Kualitas × 15%) + (Pelaporan × 10%)
                        </div>
                        <div class="small-muted mt-2">
                            Setiap komponen menggunakan skala 0–100. Bila komponen kualitas atau pelaporan belum diisi,
                            bobot komponen yang tersedia dinormalisasi ulang agar total tetap 100%.
                        </div>
                    </div>
                </div>

                <div class="helper-note">
                    <strong>Perhatian:</strong> perubahan bobot memengaruhi perhitungan SPS secara langsung.
                    Nilai snapshot pada leaderboard hanya berubah setelah tombol <em>Hitung Ulang SPS</em> dijalankan.
                </div>
            </div>
        </div>
    @elseif($tab === 'penilaian')
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Penilaian Kualitas dan Pelaporan</h2>
                    <div class="panel-sub">Nilai manual per tim untuk periode {{ $period }}.</div>
                </div>
                <form method="GET" action="{{ route('settings.index') }}" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="tab" value="penilaian">
                    <label for="period" class="form-label mb-0">Periode</label>
                    <select name="period" id="period" class="form-select form-select-sm" style="width: 110px" onchange="this.form.submit()">
                        @foreach($periods as $option)
                            <option value="{{ $option }}" @selected($option == $period)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            @if($teams->isEmpty())
                <x-empty icon="users" title="Belum ada tim" text="Tambahkan tim terlebih dahulu untuk mengisi penilaian." />
            @else
                <div class="table-wrap">
                    <table class="table-clean">
                        <thead>
                            <tr>
                                <th>Tim</th>
                                <th>Ketua Tim</th>
                                <th class="num">Kualitas</th>
                                <th class="num">Pelaporan</th>
                                <th>Dinilai Oleh</th>
                                <th>Waktu Penilaian</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($teams as $team)
                                @php($assessment = $assessments->get($team->id))
                                <tr>
                                    <td>
                                        <a href="{{ route('teams.show', [$team, 'period' => $period]) }}" class="row-title">{{ $team->name }}</a>
                                        <span class="row-sub">{{ $team->code }}</span>
                                    </td>
                                    <td>{{ $team->leader?->name ?? '-' }}</td>
                                    <td class="num">{{ $assessment ? number_format($assessment->quality_score, 1, ',', '.') : '—' }}</td>
                                    <td class="num">{{ $assessment ? number_format($assessment->reporting_score, 1, ',', '.') : '—' }}</td>
                                    <td>{{ $assessment?->assessor?->name ?? '—' }}</td>
                                    <td class="text-nowrap">{{ $assessment?->assessed_at ? id_datetime($assessment->assessed_at) : '—' }}</td>
                                    <td class="cell-actions">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#assessmentModal{{ $team->id }}">
                                            <x-icon name="pencil" :size="13" /> {{ $assessment ? 'Ubah' : 'Input' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="panel-foot">
                Nilai kualitas dan pelaporan diisi berdasarkan evaluasi hasil kerja dan ketepatan penyampaian laporan tim.
            </div>
        </div>

        @foreach($teams as $team)
            @php($assessment = $assessments->get($team->id))
            <div class="modal fade" id="assessmentModal{{ $team->id }}" tabindex="-1" aria-labelledby="assessmentModalLabel{{ $team->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content text-start">
                        <form method="POST" action="{{ route('assessments.store') }}">
                            @csrf
                            <input type="hidden" name="team_id" value="{{ $team->id }}">
                            <input type="hidden" name="period" value="{{ $period }}">
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title" id="assessmentModalLabel{{ $team->id }}">Penilaian {{ $team->name }}</h5>
                                    <div class="small-muted">Periode {{ $period }}</div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="quality_score_{{ $team->id }}" class="form-label">Kualitas Hasil (0–100) <span class="req">*</span></label>
                                        <input type="number" step="0.01" min="0" max="100" name="quality_score" id="quality_score_{{ $team->id }}" class="form-control" value="{{ old('quality_score', $assessment?->quality_score ?? 80) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reporting_score_{{ $team->id }}" class="form-label">Kedisiplinan Pelaporan (0–100) <span class="req">*</span></label>
                                        <input type="number" step="0.01" min="0" max="100" name="reporting_score" id="reporting_score_{{ $team->id }}" class="form-control" value="{{ old('reporting_score', $assessment?->reporting_score ?? 80) }}" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="notes_{{ $team->id }}" class="form-label">Catatan Evaluasi</label>
                                        <textarea name="notes" id="notes_{{ $team->id }}" rows="3" maxlength="2000" class="form-control">{{ old('notes', $assessment?->notes) }}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Penilaian</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @elseif($tab === 'import')
        <div class="detail-grid">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Import Data Kegiatan</h2>
                        <div class="panel-sub">Perbarui target, realisasi, deadline, dan data kegiatan melalui Excel.</div>
                    </div>
                    <a href="{{ route('import.template') }}" class="btn btn-outline-primary btn-sm">
                        <x-icon name="download" :size="14" /> Unduh Template
                    </a>
                </div>
                <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="panel-body">
                        <div class="mb-3">
                            <label for="file" class="form-label">Berkas Excel / CSV <span class="req">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".xlsx,.xls,.csv,.txt" required>
                            <div class="form-text">Format .xlsx, .xls, atau .csv. Ukuran maksimal 10 MB. Tab pertama akan dibaca sebagai data.</div>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        @if($importResult)
                            <div class="alert alert-{{ $importResult['failed'] > 0 ? 'warning' : 'success' }} mb-3">
                                <span class="alert-icon"><x-icon :name="$importResult['failed'] > 0 ? 'alert-triangle' : 'check-circle'" :size="16" /></span>
                                <div>
                                    <strong>Hasil impor:</strong> {{ $importResult['created'] }} ditambahkan,
                                    {{ $importResult['updated'] }} diperbarui, {{ $importResult['failed'] }} gagal.
                                    @if(! empty($importResult['errors']))
                                        <ul class="mt-2 mb-0">
                                            @foreach(array_slice($importResult['errors'], 0, 10) as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                        @if(count($importResult['errors']) > 10)
                                            <div class="mt-1">Dan {{ count($importResult['errors']) - 10 }} pesan lainnya.</div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="helper-note">
                            <strong>Cara kerja:</strong> baris dengan <em>Kode</em> yang sudah ada akan diperbarui; kode baru akan menambah kegiatan.
                            Perubahan nilai realisasi dicatat sebagai riwayat penyesuaian. Unduh template untuk melihat kolom yang didukung.
                        </div>
                    </div>
                    <div class="panel-foot d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <x-icon name="upload" :size="14" /> Mulai Import
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <div class="panel">
                    <div class="panel-head">
                        <h2>Kolom yang Didukung</h2>
                    </div>
                    <div class="panel-body">
                        <ul class="clean-list">
                            <li><strong>Kode</strong> dan <strong>Nama</strong> — wajib.</li>
                            <li><strong>Tim</strong> — kode atau nama tim yang terdaftar.</li>
                            <li><strong>Ketua</strong> — username atau nama ketua tim.</li>
                            <li><strong>Jenis</strong> — survei, sensus, pemutakhiran, pendataan, lainnya.</li>
                            <li><strong>Tahun</strong>, <strong>Target</strong>, <strong>Satuan</strong>, <strong>Realisasi</strong>.</li>
                            <li><strong>Indikator</strong>, <strong>Tanggal Mulai</strong>, <strong>Deadline</strong>, <strong>Status</strong>.</li>
                            <li><strong>Catatan</strong> dan <strong>Tim Pendukung</strong> (pisahkan dengan koma).</li>
                        </ul>
                    </div>
                </div>

                <div class="helper-note">
                    <strong>Catatan data:</strong> target, realisasi, dan deadline contoh pada aplikasi ini adalah data perencanaan
                    untuk keperluan demonstrasi, bukan angka resmi. Gunakan import untuk menggantinya dengan data resmi.
                </div>
            </div>
        </div>
    @elseif($tab === 'sistem')
        <div class="stat-grid is-four">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Kegiatan Survei</div>
                    <div class="stat-value">{{ number_id($stats['surveys']) }}</div>
                    <div class="stat-meta">Seluruh periode</div>
                </div>
                <span class="stat-icon"><x-icon name="clipboard" :size="18" /></span>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Tim Terdaftar</div>
                    <div class="stat-value">{{ number_id($stats['teams']) }}</div>
                    <div class="stat-meta">Unit kerja</div>
                </div>
                <span class="stat-icon"><x-icon name="users" :size="18" /></span>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Pengguna</div>
                    <div class="stat-value">{{ number_id($stats['users']) }}</div>
                    <div class="stat-meta">Akun terdaftar</div>
                </div>
                <span class="stat-icon"><x-icon name="user-cog" :size="18" /></span>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Catatan Aktivitas</div>
                    <div class="stat-value">{{ number_id($stats['logs']) }}</div>
                    <div class="stat-meta">Audit trail</div>
                </div>
                <span class="stat-icon"><x-icon name="activity" :size="18" /></span>
            </div>
        </div>

        <div class="detail-grid">
            <div class="panel">
                <div class="panel-head">
                    <h2>Informasi Aplikasi</h2>
                </div>
                <div class="panel-body">
                    <dl class="meta-list">
                        <div><dt>Nama Aplikasi</dt><dd>{{ config('bps.app_name') }}</dd></div>
                        <div><dt>Institusi</dt><dd>{{ config('bps.institution') }}</dd></div>
                        <div><dt>Alamat</dt><dd>{{ config('bps.address') }}</dd></div>
                        <div><dt>Tagline</dt><dd>{{ config('bps.tagline') }}</dd></div>
                        <div><dt>Versi Laravel</dt><dd>{{ app()->version() }}</dd></div>
                        <div><dt>Versi PHP</dt><dd>{{ PHP_VERSION }}</dd></div>
                        <div><dt>Zona Waktu</dt><dd>{{ config('app.timezone') }}</dd></div>
                    </dl>
                </div>
            </div>

            <div>
                <div class="panel">
                    <div class="panel-head">
                        <h2>Kebijakan Data</h2>
                    </div>
                    <div class="panel-body">
                        <ul class="clean-list">
                            <li>Target, realisasi, dan deadline contoh pada data awal adalah perencanaan demonstrasi dan dapat diubah.</li>
                            <li>Nama kegiatan survei mengacu pada daftar kegiatan BPS Kabupaten Nunukan.</li>
                            <li>Realisasi bersifat riwayat penambahan; koreksi dilakukan melalui penyesuaian yang tercatat.</li>
                            <li>Perubahan data penting dicatat pada riwayat aktivitas.</li>
                        </ul>
                        <a href="{{ route('logs.index') }}" class="btn btn-outline-secondary btn-sm mt-2">
                            <x-icon name="activity" :size="14" /> Buka Riwayat Aktivitas
                        </a>
                    </div>
                </div>

                <div class="helper-note">
                    <strong>Metode penilaian:</strong> SPS dihitung langsung dari data target, waktu, kualitas, dan pelaporan.
                    Tim tanpa data penilaian yang memadai tidak diberi peringkat dan tidak dianggap berkinerja nol.
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const inputs = document.querySelectorAll('.weight-input');
        const totalEl = document.getElementById('weightTotal');
        const warningEl = document.getElementById('weightWarning');
        if (!inputs.length || !totalEl) return;

        function refresh() {
            let total = 0;
            inputs.forEach(function (input) {
                total += parseFloat(input.value) || 0;
            });
            totalEl.textContent = total.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
            if (warningEl) {
                warningEl.classList.toggle('d-none', Math.abs(total - 100) < 0.01);
            }
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', refresh);
        });
        refresh();
    })();
</script>
@endpush
