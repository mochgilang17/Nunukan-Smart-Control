<?php

namespace Database\Seeders;

use App\Models\PerformanceIndicator;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $indicators = [
            [
                'code' => PerformanceIndicator::CODE_TARGET,
                'name' => 'Pencapaian Target',
                'description' => 'Perbandingan realisasi terhadap target kegiatan, dibatasi maksimal 100%.',
                'weight' => 0.50,
            ],
            [
                'code' => PerformanceIndicator::CODE_TIME,
                'name' => 'Ketepatan Waktu',
                'description' => 'Perbandingan progres aktual dengan jadwal linier antara tanggal mulai dan deadline.',
                'weight' => 0.25,
            ],
            [
                'code' => PerformanceIndicator::CODE_QUALITY,
                'name' => 'Kualitas Hasil Pekerjaan',
                'description' => 'Penilaian kualitas hasil pekerjaan tim oleh pihak yang berwenang.',
                'weight' => 0.15,
            ],
            [
                'code' => PerformanceIndicator::CODE_REPORTING,
                'name' => 'Kedisiplinan Pelaporan',
                'description' => 'Penilaian ketepatan dan kelengkapan pelaporan perkembangan kegiatan.',
                'weight' => 0.10,
            ],
        ];

        foreach ($indicators as $indicator) {
            PerformanceIndicator::updateOrCreate(['code' => $indicator['code']], $indicator);
        }

        $teamData = [
            ['code' => 'TSS', 'name' => 'Tim Statistik Sosial', 'description' => 'Mengelola survei sosial, kependudukan, dan ketenagakerjaan.'],
            ['code' => 'TSP', 'name' => 'Tim Statistik Produksi', 'description' => 'Mengelola survei produksi, pertanian, dan ekonomi rumah tangga.'],
            ['code' => 'TNW', 'name' => 'Tim Neraca Wilayah dan Analisis Statistik', 'description' => 'Mengelola neraca wilayah, analisis, dan pendataan potensi desa.'],
            ['code' => 'TIPDS', 'name' => 'Tim Integrasi Pengolahan dan Diseminasi Statistik', 'description' => 'Mengelola pengolahan data, diseminasi, dan survei khusus.'],
            ['code' => 'TUK', 'name' => 'Tim Umum dan Kepegawaian', 'description' => 'Mendukung administrasi umum, keuangan, dan kepegawaian.'],
        ];

        $teams = [];
        foreach ($teamData as $data) {
            $teams[$data['code']] = Team::updateOrCreate(['code' => $data['code']], $data + ['is_active' => true]);
        }

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Sistem',
                'email' => 'admin@nunukan.bps.go.id',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
                'jabatan' => 'Administrator Aplikasi',
                'is_active' => true,
            ]
        );

        $teamUsers = [
            'TSS' => ['Ketua Tim Statistik Sosial', 'Anggota Statistik Sosial', 'Sosial'],
            'TSP' => ['Ketua Tim Statistik Produksi', 'Anggota Statistik Produksi', 'Produksi'],
            'TNW' => ['Ketua Tim Neraca Wilayah dan Analisis Statistik', 'Anggota Neraca Wilayah', 'Neraca'],
            'TIPDS' => ['Ketua Tim Integrasi Pengolahan dan Diseminasi Statistik', 'Anggota Pengolahan Data', 'IPDS'],
            'TUK' => ['Ketua Tim Umum dan Kepegawaian', 'Anggota Umum dan Keuangan', 'Umum'],
        ];

        foreach ($teamUsers as $code => [$leaderName, $memberName, $slug]) {
            $leader = User::updateOrCreate(
                ['username' => 'ketua.'.strtolower($slug)],
                [
                    'name' => $leaderName,
                    'email' => 'ketua.'.strtolower($slug).'@nunukan.bps.go.id',
                    'password' => Hash::make('ketua123'),
                    'role' => User::ROLE_KETUA_TIM,
                    'team_id' => $teams[$code]->id,
                    'jabatan' => 'Ketua '.$teams[$code]->name,
                    'is_active' => true,
                ]
            );

            $member = User::updateOrCreate(
                ['username' => 'anggota.'.strtolower($slug)],
                [
                    'name' => $memberName,
                    'email' => 'anggota.'.strtolower($slug).'@nunukan.bps.go.id',
                    'password' => Hash::make('anggota123'),
                    'role' => User::ROLE_ANGGOTA,
                    'team_id' => $teams[$code]->id,
                    'jabatan' => 'Anggota '.$teams[$code]->name,
                    'is_active' => true,
                ]
            );

            $teams[$code]->update(['leader_id' => $leader->id]);

            foreach ([$leader, $member] as $teamUser) {
                $teams[$code]->members()->syncWithoutDetaching([
                    $teamUser->id => [
                        'role_in_team' => $teamUser->role === User::ROLE_KETUA_TIM ? 'Ketua Tim' : 'Anggota',
                        'joined_at' => now()->startOfYear()->toDateString(),
                    ],
                ]);
            }
        }

        $this->command?->info('Akun utama dibuat: admin, ketua.*, anggota.*');
    }
}
