<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — {{ config('bps.app_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/bps-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
<div class="login-page">
    <section class="login-visual">
        <div class="login-brand">
            <img src="{{ asset('assets/img/bps-logo.jpg') }}" alt="Logo Badan Pusat Statistik">
            <div>
                <div class="name">{{ config('bps.app_name') }}</div>
                <div class="inst">BPS Kabupaten Nunukan</div>
            </div>
        </div>

        <div class="login-hero">
            <span class="eyebrow"><x-icon name="shield" :size="12" /> Sistem Monitoring Internal</span>
            <h1>Pusat kendali survei dan kinerja tim statistik.</h1>
            <p class="tagline">“{{ config('bps.tagline') }}”</p>

            <ul class="login-points">
                <li><x-icon name="check" :size="14" /> Pantau target, realisasi, dan deadline seluruh kegiatan survei.</li>
                <li><x-icon name="check" :size="14" /> Ukur kinerja tim secara transparan dengan Smart Performance Score.</li>
                <li><x-icon name="check" :size="14" /> Dukung evaluasi dan pengambilan keputusan berbasis data.</li>
            </ul>
        </div>

        <div class="login-foot">
            {{ config('bps.institution') }}<br>
            {{ config('bps.address') }}
        </div>
    </section>

    <section class="login-form-side">
        <div class="login-form-box">
            <div class="mobile-brand">
                <img src="{{ asset('assets/img/bps-logo.jpg') }}" alt="Logo BPS">
                <div>
                    <div class="fw-650 fs-14">{{ config('bps.app_name') }}</div>
                    <div class="small-muted">BPS Kabupaten Nunukan</div>
                </div>
            </div>

            <h2>Masuk ke akun Anda</h2>
            <p class="lead">Gunakan akun yang telah diberikan administrator untuk mengakses sistem.</p>

            @if($errors->any())
                <div class="alert alert-danger mb-3">
                    <span class="alert-icon"><x-icon name="alert-circle" :size="16" /></span>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success mb-3">
                    <span class="alert-icon"><x-icon name="check-circle" :size="16" /></span>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" autocomplete="off">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label">Username atau Email</label>
                    <input type="text" class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" placeholder="contoh: admin" required autofocus>
                    @error('login')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Masukkan kata sandi" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="login-extra">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    <span>Lupa kata sandi? Hubungi administrator.</span>
                </div>

                <button type="submit" class="btn btn-primary login-submit">
                    <x-icon name="lock" :size="15" /> Masuk ke Sistem
                </button>
            </form>

            @if(config('app.debug'))
                <details class="login-demo">
                    <summary>Akun demo lingkungan pengembangan</summary>
                    <div class="demo-body">
                        <table>
                            <tr><td>Super Admin</td><td>admin / admin123</td></tr>
                            <tr><td>Kepala BPS</td><td>kepala / kepala123</td></tr>
                            <tr><td>Ketua Tim</td><td>ketua.sosial / ketua123</td></tr>
                            <tr><td>Operator</td><td>operator.sosial / operator123</td></tr>
                        </table>
                    </div>
                </details>
            @endif

            <div class="login-copyright">
                &copy; {{ date('Y') }} {{ config('bps.institution') }}<br>
                Nunukan Smart Control &middot; Survey &amp; Team Performance Monitoring
            </div>
        </div>
    </section>
</div>
</body>
</html>
