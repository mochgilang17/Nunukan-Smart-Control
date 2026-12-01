<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Monitoring Kinerja {{ $period }}</title>
    <style>
        @page { margin: 22px 26px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px;
            color: #24313d;
            margin: 0;
            line-height: 1.4;
        }
        .pdf-header {
            border-bottom: 2px solid #145c9e;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .pdf-header table { width: 100%; border-collapse: collapse; }
        .pdf-header td { vertical-align: middle; }
        .pdf-logo { width: 46px; }
        .pdf-inst { font-size: 10px; font-weight: bold; color: #145c9e; letter-spacing: .3px; }
        .pdf-app { font-size: 8px; color: #6b7785; margin-top: 2px; }
        .pdf-title { text-align: right; }
        .pdf-title h1 { font-size: 15px; margin: 0 0 3px; color: #0f2a44; }
        .pdf-title .sub { font-size: 9px; color: #52606d; }
        .meta-row { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta-row td { padding: 3px 0; font-size: 8.8px; color: #52606d; }
        .meta-row td strong { color: #24313d; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px; }
        .summary td {
            width: 25%;
            border: 1px solid #dbe3eb;
            background: #f7f9fb;
            padding: 8px 9px;
            vertical-align: top;
        }
        .summary .label { font-size: 7.6px; text-transform: uppercase; letter-spacing: .4px; color: #6b7785; }
        .summary .value { font-size: 15px; font-weight: bold; color: #0f2a44; margin-top: 2px; }
        .summary .value.accent { color: #145c9e; }
        h2 {
            font-size: 10px;
            color: #0f2a44;
            margin: 14px 0 6px;
            padding-bottom: 4px;
            border-bottom: 1px solid #e4eaf0;
        }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th {
            background: #eef3f8;
            color: #33465a;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: .3px;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #dbe3eb;
        }
        table.data td {
            padding: 4.5px 6px;
            border: 1px solid #e4eaf0;
            vertical-align: top;
        }
        table.data tbody tr:nth-child(even) td { background: #fafbfd; }
        table.data .num { text-align: right; }
        table.data .center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 2px;
            font-size: 7.5px;
            font-weight: bold;
            background: #eef3f8;
            color: #33465a;
        }
        .badge-good { background: #e6f4ec; color: #1f6b43; }
        .badge-warn { background: #fdf3e2; color: #8a5b11; }
        .badge-bad { background: #fbeaea; color: #9c2b2b; }
        .muted { color: #6b7785; }
        .footer {
            position: fixed;
            bottom: -12px;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #8a96a3;
            border-top: 1px solid #e4eaf0;
            padding-top: 5px;
        }
        .footer .right { float: right; }
        .note {
            margin-top: 10px;
            font-size: 7.8px;
            color: #6b7785;
            border-left: 2px solid #dbe3eb;
            padding-left: 7px;
        }
        .columns { width: 100%; border-collapse: collapse; }
        .columns > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 5px; }
        .columns > tbody > tr > td:first-child { padding-left: 0; }
        .columns > tbody > tr > td:last-child { padding-right: 0; }
    </style>
</head>
<body>
    @php
        $logo = public_path('assets/img/bps-logo.jpg');
        $categoryLabel = $category === 'all' ? 'Semua jenis kegiatan' : ($categories[$category] ?? $category);
        $selectedResult = $teamId ? $results->firstWhere('team_id', $teamId) : null;
        $teamLabel = $teamId ? ($selectedResult['team']->name ?? 'Tim terpilih') : 'Semua tim';
    @endphp

    <div class="footer">
        {{ config('bps.app_name') }} &middot; {{ config('bps.institution') }}
        <span class="right">Dicetak {{ now()->locale('id')->translatedFormat('j F Y, H:i') }} WITA</span>
    </div>

    <div class="pdf-header">
        <table>
            <tr>
                <td style="width: 54px;">
                    @if(file_exists($logo))
                        <img src="{{ $logo }}" alt="BPS" class="pdf-logo">
                    @endif
                </td>
                <td>
                    <div class="pdf-inst">{{ strtoupper(config('bps.institution')) }}</div>
                    <div class="pdf-app">{{ config('bps.app_name') }} &middot; {{ config('bps.tagline') }}</div>
                </td>
                <td class="pdf-title">
                    <h1>Laporan Monitoring Kinerja</h1>
                    <div class="sub">Periode {{ $period }} &middot; {{ $categoryLabel }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-row">
        <tr>
            <td style="width: 33%;"><strong>Filter tim:</strong> {{ $teamLabel }}</td>
            <td style="width: 33%;"><strong>Jumlah kegiatan:</strong> {{ number_id($surveys->count()) }}</td>
            <td style="width: 34%;"><strong>Tanggal cetak:</strong> {{ id_date(now()) }}</td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Total Target</div>
                <div class="value">{{ number_id($targetTotal) }}</div>
            </td>
            <td>
                <div class="label">Total Realisasi</div>
                <div class="value">{{ number_id($realizationTotal) }}</div>
            </td>
            <td>
                <div class="label">Capaian Keseluruhan</div>
                <div class="value accent">{{ number_format($achievement, 1, ',', '.') }}%</div>
            </td>
            <td>
                <div class="label">Selesai / Terlambat</div>
                <div class="value">{{ $completed->count() }} <span class="muted" style="font-size: 9px;">/ {{ $late->count() }}</span></div>
            </td>
        </tr>
    </table>

    <h2>Rekap Kinerja Tim</h2>
    @if($results->isEmpty())
        <p class="muted">Belum ada data kinerja tim pada filter ini.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 30px;" class="center">No</th>
                    <th>Nama Tim</th>
                    <th class="num" style="width: 55px;">Kegiatan</th>
                    <th class="num" style="width: 65px;">Target</th>
                    <th class="num" style="width: 75px;">Realisasi</th>
                    <th class="num" style="width: 55px;">Capaian</th>
                    <th class="num" style="width: 45px;">SPS</th>
                    <th style="width: 90px;">Status Kinerja</th>
                </tr>
            </thead>
            <tbody>
                @php $rank = 0; @endphp
                @foreach($results as $row)
                    @php $rank = $row['eligible'] ? $rank + 1 : $rank; @endphp
                    <tr>
                        <td class="center">{{ $row['eligible'] ? $rank : '—' }}</td>
                        <td>
                            <strong>{{ $row['team']->name }}</strong>
                            <div class="muted" style="font-size: 7.8px;">{{ $row['team']->leader?->name ?? 'Ketua belum ditetapkan' }}</div>
                        </td>
                        <td class="num">{{ $row['surveys_count'] }}</td>
                        <td class="num">{{ number_id($row['target_total']) }}</td>
                        <td class="num">{{ number_id($row['realization_total']) }}</td>
                        <td class="num">{{ $row['achievement'] !== null ? number_format($row['achievement'], 1, ',', '.').'%' : '—' }}</td>
                        <td class="num"><strong>{{ $row['eligible'] ? number_format($row['sps'], 2, ',', '.') : '—' }}</strong></td>
                        <td>
                            @php
                                $statusClass = match ($row['status']) {
                                    'excellent', 'very_good' => 'badge-good',
                                    'good' => '',
                                    'needs_improvement' => 'badge-warn',
                                    'poor' => 'badge-bad',
                                    default => '',
                                };
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ $row['status_label'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Rincian Kegiatan</h2>
    @if($surveys->isEmpty())
        <p class="muted">Belum ada kegiatan pada filter ini.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 24px;" class="center">No</th>
                    <th>Kegiatan</th>
                    <th>Tim</th>
                    <th class="num" style="width: 60px;">Target</th>
                    <th class="num" style="width: 60px;">Realisasi</th>
                    <th class="num" style="width: 52px;">Capaian</th>
                    <th style="width: 65px;">Deadline</th>
                    <th style="width: 72px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($surveys as $index => $survey)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $survey->name }}</strong>
                            <div class="muted" style="font-size: 7.8px;">{{ $survey->code }}</div>
                        </td>
                        <td>{{ $survey->team?->name ?? '—' }}</td>
                        <td class="num">{{ number_id($survey->target) }}</td>
                        <td class="num">{{ number_id($survey->realisasi) }}</td>
                        <td class="num">{{ percent_id($survey->progress_percent) }}</td>
                        <td>{{ $survey->deadline ? id_date($survey->deadline) : '—' }}</td>
                        <td>
                            <span class="badge {{ $survey->is_overdue ? 'badge-bad' : ($survey->status === 'completed' ? 'badge-good' : '') }}">
                                {{ $survey->display_status_label }}
                            </span>
                            @if($survey->is_overdue)
                                <div class="muted" style="font-size: 7.4px;">Lewat {{ abs($survey->days_remaining) }} hari</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="note">
        <strong>Catatan metodologi:</strong> Capaian target dibatasi maksimal 100%. Smart Performance Score (SPS) dihitung dari
        komponen target (50%), ketepatan waktu (25%), kualitas hasil (15%), dan kedisiplinan pelaporan (10%). Komponen yang belum
        tersedia dinormalisasi ulang dari bobot komponen yang ada. Tim tanpa data penilaian yang memadai tidak diberi peringkat.
        Target, realisasi, dan deadline pada data demonstrasi bersifat contoh perencanaan dan dapat diperbarui melalui aplikasi.
    </div>
</body>
</html>
