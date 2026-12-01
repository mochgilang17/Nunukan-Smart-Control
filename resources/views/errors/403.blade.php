<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Ditolak</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/bps-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body { background: #f4f6f8; font-family: Inter, "Segoe UI", system-ui, sans-serif; color: #24313d; }
        .error-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .error-card { width: 100%; max-width: 460px; background: #fff; border: 1px solid #e4eaf0; border-radius: 6px; padding: 34px 32px 28px; text-align: center; box-shadow: 0 1px 2px rgba(15, 42, 68, .04); }
        .error-card img { width: 52px; height: 52px; object-fit: contain; margin-bottom: 14px; }
        .error-code { font-size: 46px; font-weight: 700; line-height: 1; color: #dbe5ef; letter-spacing: -1px; margin-bottom: 6px; }
        .error-card h1 { font-size: 19px; font-weight: 650; margin: 0 0 8px; color: #0f2a44; }
        .error-card p { font-size: 12.5px; color: #6b7785; line-height: 1.6; margin-bottom: 22px; }
        .error-foot { margin-top: 22px; padding-top: 14px; border-top: 1px solid #eef2f6; font-size: 10.5px; color: #8a96a3; }
    </style>
</head>
<body>
    <main class="error-wrap">
        <div class="error-card">
            <img src="{{ asset('assets/img/bps-logo.jpg') }}" alt="Logo Badan Pusat Statistik">
            <div class="error-code">403</div>
            <h1>Akses Ditolak</h1>
            <p>
                Akun Anda tidak memiliki hak akses untuk membuka halaman ini.
                Hubungi Super Admin apabila akses ini diperlukan untuk pekerjaan Anda.
            </p>
            <div class="d-grid gap-2">
                <a href="{{ url('/dashboard') }}" class="btn btn-primary justify-content-center">Kembali ke Dashboard</a>
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary justify-content-center">Halaman Sebelumnya</a>
            </div>
            <div class="error-foot">{{ config('bps.institution') }} &middot; {{ config('bps.app_name') }}</div>
        </div>
    </main>
</body>
</html>
