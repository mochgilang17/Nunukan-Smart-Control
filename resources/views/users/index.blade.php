@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('topbar', 'Manajemen Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Manajemen Pengguna</h1>
            <p class="page-subtitle">Kelola akun, peran, status aktif, dan keterkaitan pengguna dengan tim.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <x-icon name="user-plus" :size="15" /> Tambah Pengguna
            </a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body tight">
            <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
                <div class="filter-field grow">
                    <label for="q" class="form-label">Pencarian</label>
                    <div class="search-field">
                        <x-icon name="search" :size="15" />
                        <input type="text" name="q" id="q" class="form-control form-control-sm" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, username, atau email...">
                    </div>
                </div>
                <div class="filter-field">
                    <label for="role" class="form-label">Peran</label>
                    <select name="role" id="role" class="form-select form-select-sm">
                        <option value="">Semua peran</option>
                        @foreach($roles as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['role'] ?? null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="active" @selected(($filters['status'] ?? null) === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? null) === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="filter" :size="14" /> Terapkan
                    </button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Pengguna</h2>
                <div class="panel-sub">{{ $users->total() }} akun terdaftar</div>
            </div>
            <span class="badge-soft">Kata sandi tidak pernah ditampilkan</span>
        </div>

        @if($users->isEmpty())
            <x-empty icon="users" title="Tidak ada pengguna" text="Belum ada akun yang sesuai dengan filter." />
        @else
            <div class="table-wrap">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Tim</th>
                            <th>Status</th>
                            <th>Terakhir Masuk</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-sm">{{ $user->initials() }}</span>
                                        <span class="min-w-0">
                                            <span class="row-title">{{ $user->name }}</span>
                                            <span class="row-sub">{{ '@'.$user->username }} &middot; {{ $user->email }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-role {{ $user->isSuperAdmin() ? 'admin' : '' }}">{{ $user->roleLabel() }}</span>
                                    @if($user->jabatan)
                                        <span class="row-sub">{{ $user->jabatan }}</span>
                                    @endif
                                </td>
                                <td>{{ $user->team?->name ?? '—' }}</td>
                                <td>
                                    @if($user->is_active)
                                        <span class="status-badge status-done">Aktif</span>
                                    @else
                                        <span class="status-badge status-cancelled">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($user->last_login_at)
                                        {{ id_datetime($user->last_login_at) }}
                                    @else
                                        <span class="text-muted">Belum pernah</span>
                                    @endif
                                </td>
                                <td class="cell-actions">
                                    <div class="action-group">
                                        <a href="{{ route('users.edit', $user) }}" class="btn-icon" title="Edit pengguna">
                                            <x-icon name="pencil" :size="14" />
                                        </a>
                                        <button type="button" class="btn-icon" title="Reset kata sandi" data-bs-toggle="modal" data-bs-target="#resetPasswordModal{{ $user->id }}">
                                            <x-icon name="key" :size="14" />
                                        </button>
                                        @if($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.toggle', $user) }}" class="d-inline"
                                                data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?">
                                                @csrf
                                                <button type="submit" class="btn-icon {{ $user->is_active ? 'danger' : '' }}" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                    <x-icon :name="$user->is_active ? 'user-x' : 'check-circle'" :size="14" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    <div class="modal fade" id="resetPasswordModal{{ $user->id }}" tabindex="-1" aria-labelledby="resetPasswordLabel{{ $user->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-sm">
                                            <div class="modal-content text-start">
                                                <form method="POST" action="{{ route('users.reset-password', $user) }}">
                                                    @csrf
                                                    <div class="modal-header">
                                                        <div>
                                                            <h5 class="modal-title" id="resetPasswordLabel{{ $user->id }}">Reset Kata Sandi</h5>
                                                            <div class="small-muted">{{ $user->name }}</div>
                                                        </div>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label for="password_{{ $user->id }}" class="form-label">Kata Sandi Baru</label>
                                                            <input type="password" class="form-control" id="password_{{ $user->id }}" name="password" minlength="8" required autocomplete="new-password">
                                                            <div class="form-text">Minimal 8 karakter. Kata sandi tidak akan ditampilkan kembali.</div>
                                                        </div>
                                                        <div>
                                                            <label for="password_confirmation_{{ $user->id }}" class="form-label">Konfirmasi Kata Sandi</label>
                                                            <input type="password" class="form-control" id="password_confirmation_{{ $user->id }}" name="password_confirmation" minlength="8" required autocomplete="new-password">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary btn-sm">Reset Kata Sandi</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        @endif
    </div>

    <div class="helper-note mt-3">
        <strong>Keamanan akun:</strong> pengguna yang dinonaktifkan tidak dapat masuk ke aplikasi, namun seluruh riwayat aktivitasnya tetap tersimpan. Reset kata sandi hanya dapat dilakukan oleh Super Admin.
    </div>
@endsection
