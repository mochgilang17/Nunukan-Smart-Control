<?php

return [
    'purpose' => 'Menyediakan satu dashboard pimpinan untuk memantau seluruh pekerjaan, target, kualitas, tenggat, dan tindak lanjut tanpa membuka banyak sheet.',

    'health' => [
        'green' => [
            'label' => 'Selesai',
            'criteria' => 'Pekerjaan tuntas dan terverifikasi',
            'action' => 'Arsipkan',
        ],
        'blue' => [
            'label' => 'Berjalan sesuai jadwal',
            'criteria' => 'Progres masih dalam jadwal',
            'action' => 'Monitoring rutin',
        ],
        'yellow' => [
            'label' => 'Deadline ≤ 3 hari',
            'criteria' => 'Tenggat tinggal 3 hari atau kurang',
            'action' => 'Perhatian Ketua Tim',
        ],
        'red' => [
            'label' => 'Melewati deadline',
            'criteria' => 'Tenggat terlewati dan belum selesai',
            'action' => 'Bahas dengan pimpinan',
        ],
        'gray' => [
            'label' => 'Tidak diperbarui > 7 hari',
            'criteria' => 'Tidak ada pembaruan lebih dari 7 hari',
            'action' => 'PJK wajib memperbarui',
        ],
    ],

    'aspects' => [
        ['name' => 'Statistik Distribusi', 'indicator' => 'Progres, kualitas, ketepatan waktu', 'pic' => 'Ketua Tim', 'team_code' => 'TDS'],
        ['name' => 'Statistik Produksi', 'indicator' => 'Progres, kualitas, ketepatan waktu', 'pic' => 'Ketua Tim', 'team_code' => 'TSP'],
        ['name' => 'Statistik Sosial', 'indicator' => 'Progres, kualitas, ketepatan waktu', 'pic' => 'Ketua Tim', 'team_code' => 'TSS'],
        ['name' => 'Neraca dan Analisis', 'indicator' => 'Progres dan kualitas output', 'pic' => 'Ketua Tim', 'team_code' => 'TNW'],
        ['name' => 'IPDS', 'indicator' => 'Pengolahan dan diseminasi', 'pic' => 'Ketua Tim', 'team_code' => 'TIPDS'],
        ['name' => 'Keuangan', 'indicator' => 'IKPA, RPD, penyerapan', 'pic' => 'Kasubbag Umum', 'team_code' => 'TUK'],
        ['name' => 'Kepegawaian', 'indicator' => 'Absensi, disiplin, SKP, cuti', 'pic' => 'Kasubbag Umum', 'team_code' => 'TUK'],
        ['name' => 'Pengadaan dan BMN', 'indicator' => 'Progres pengadaan, kondisi aset', 'pic' => 'Kasubbag Umum', 'team_code' => 'TUK'],
        ['name' => 'Humas dan PPID', 'indicator' => 'Publikasi, layanan, pengaduan', 'pic' => 'PJK', 'team_code' => 'TUK'],
        ['name' => 'Mitra Statistik', 'indicator' => 'Kebutuhan, ketersediaan, kinerja', 'pic' => 'Ketua Tim', 'team_code' => null],
        ['name' => 'Anak Magang', 'indicator' => 'Target pekerjaan dan output', 'pic' => 'Mentor', 'team_code' => null],
        ['name' => 'Disposisi Pimpinan', 'indicator' => 'Penyelesaian arahan', 'pic' => 'PIC', 'team_code' => null],
    ],

    'weekly_mechanism' => [
        ['time' => 'Harian', 'pic' => 'PJK', 'activity' => 'Update progres'],
        ['time' => 'Jumat 14.00', 'pic' => 'PJK', 'activity' => 'Finalisasi progres mingguan'],
        ['time' => 'Jumat 16.00', 'pic' => 'Ketua Tim', 'activity' => 'Verifikasi pekerjaan anggota'],
        ['time' => 'Senin', 'pic' => 'Kepala BPS', 'activity' => 'Evaluasi dashboard'],
        ['time' => 'Senin', 'pic' => 'Ketua Tim', 'activity' => 'Tindak lanjut keputusan rapat'],
        ['time' => 'Akhir bulan', 'pic' => 'Kasubbag Umum dan Ketua Tim', 'activity' => 'Evaluasi KPI pegawai'],
    ],

    'rules' => [
        'Tidak ada pekerjaan tanpa target dan deadline.',
        'Tidak ada pekerjaan tanpa penanggung jawab.',
        'Tidak ada pekerjaan dinyatakan selesai tanpa bukti dukung.',
        'Tidak ada pekerjaan terlambat tanpa penjelasan dan tindak lanjut.',
        'Tidak ada laporan capaian tanpa verifikasi Ketua Tim.',
    ],
];
