<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\PerformanceScore;
use App\Models\QualityAssessment;
use App\Models\Realization;
use App\Models\Survey;
use App\Models\Team;
use App\Models\User;
use App\Services\SpsService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SurveySeeder extends Seeder
{
    public function run(): void
    {
        $teams = Team::pluck('id', 'code');
        $admin = User::where('username', 'admin')->first();
        $leaders = User::where('role', User::ROLE_KETUA_TIM)->get()->keyBy('team_id');

        $surveys = [
            [
                'code' => 'SUSENAS-2026-03',
                'name' => 'Survei Sosial Ekonomi Nasional (SUSENAS) Maret 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 700,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-03-01',
                'deadline' => '2026-03-31',
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => '2026-03-28',
                'notes' => 'Seluruh dokumen hasil pendataan telah diserahkan ke bagian pengolahan.',
                'description' => 'Pendataan sosial ekonomi rumah tangga untuk memperoleh data pengeluaran, konsumsi, kesehatan, dan pendidikan.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-03-10', 250, 'Pendataan wilayah utara'],
                    ['2026-03-20', 300, 'Pendataan wilayah selatan'],
                    ['2026-03-28', 150, 'Pemeriksaan dan pelengkapan dokumen'],
                ],
            ],
            [
                'code' => 'SUSENAS-2026-09',
                'name' => 'Survei Sosial Ekonomi Nasional (SUSENAS) September 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 700,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-09-01',
                'deadline' => '2026-10-31',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Kendala akses ke wilayah pulau mempengaruhi kecepatan pendataan.',
                'description' => 'Pendataan sosial ekonomi rumah tangga semester kedua tahun 2026 di wilayah Kabupaten Nunukan.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-09-10', 200, 'Pendataan gelombang pertama'],
                    ['2026-10-05', 250, 'Pendataan gelombang kedua'],
                    ['2026-11-10', 120, 'Pendataan wilayah terpencil'],
                    ['2026-11-25', 50, 'Pelengkapan dokumen'],
                ],
            ],
            [
                'code' => 'SAKERNAS-2026-02',
                'name' => 'Survei Angkatan Kerja Nasional (SAKERNAS) Februari 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 640,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-02-01',
                'deadline' => '2026-02-28',
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => '2026-02-25',
                'notes' => 'Pelaporan triwulanan selesai lebih awal dari jadwal.',
                'description' => 'Pengumpulan data ketenagakerjaan untuk menghasilkan indikator angkatan kerja, kesempatan kerja, dan pengangguran.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-02-08', 240, 'Pendataan gelombang pertama'],
                    ['2026-02-18', 260, 'Pendataan gelombang kedua'],
                    ['2026-02-25', 140, 'Pemeriksaan dokumen'],
                ],
            ],
            [
                'code' => 'SAKERNAS-2026-05',
                'name' => 'Survei Angkatan Kerja Nasional (SAKERNAS) Mei 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 640,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-05-01',
                'deadline' => '2026-05-31',
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => '2026-05-30',
                'notes' => 'Target terpenuhi dan seluruh dokumen sudah diarsipkan.',
                'description' => 'Pengumpulan data ketenagakerjaan periode Mei 2026 di Kabupaten Nunukan.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-05-08', 250, 'Pendataan gelombang pertama'],
                    ['2026-05-20', 250, 'Pendataan gelombang kedua'],
                    ['2026-05-30', 140, 'Pemeriksaan dokumen'],
                ],
            ],
            [
                'code' => 'SAKERNAS-2026-08',
                'name' => 'Survei Angkatan Kerja Nasional (SAKERNAS) Agustus 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 640,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-08-01',
                'deadline' => '2026-08-31',
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => '2026-08-29',
                'notes' => 'Pelaksanaan selesai sesuai jadwal.',
                'description' => 'Pengumpulan data ketenagakerjaan periode Agustus 2026 di Kabupaten Nunukan.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-08-10', 300, 'Pendataan gelombang pertama'],
                    ['2026-08-25', 340, 'Pendataan dan pemeriksaan dokumen'],
                ],
            ],
            [
                'code' => 'SAKERNAS-2026-11',
                'name' => 'Survei Angkatan Kerja Nasional (SAKERNAS) November 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 640,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-11-01',
                'deadline' => '2026-11-30',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Sebagian wilayah belum selesai karena kendala transportasi laut.',
                'description' => 'Pengumpulan data ketenagakerjaan periode November 2026 di Kabupaten Nunukan.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-11-10', 200, 'Pendataan gelombang pertama'],
                    ['2026-11-20', 180, 'Pendataan gelombang kedua'],
                    ['2026-11-28', 132, 'Pendataan wilayah perbatasan'],
                ],
            ],
            [
                'code' => 'SERUTI-2026-Q3',
                'name' => 'Survei Ekonomi Rumah Tangga Triwulanan (SERUTI) Triwulan III 2026',
                'team' => 'TSP',
                'category' => 'survei',
                'period' => 2026,
                'target' => 240,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-07-01',
                'deadline' => '2026-09-30',
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => '2026-09-26',
                'notes' => 'Data telah direkap dan diserahkan untuk penyusunan neraca.',
                'description' => 'Pendataan ekonomi rumah tangga triwulanan untuk mendukung penyusunan indikator ekonomi wilayah.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan dokumen dinyatakan lengkap.',
                'supporting' => ['TNW'],
                'chunks' => [
                    ['2026-08-15', 120, 'Pendataan gelombang pertama'],
                    ['2026-09-20', 120, 'Pendataan dan pemeriksaan dokumen'],
                ],
            ],
            [
                'code' => 'SERUTI-2026-Q4',
                'name' => 'Survei Ekonomi Rumah Tangga Triwulanan (SERUTI) Triwulan IV 2026',
                'team' => 'TSP',
                'category' => 'survei',
                'period' => 2026,
                'target' => 240,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-10-01',
                'deadline' => '2026-12-15',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Pendataan berjalan sesuai jadwal, pemeriksaan dokumen dilakukan bertahap.',
                'description' => 'Pendataan ekonomi rumah tangga triwulan IV tahun 2026 untuk mendukung penyusunan indikator ekonomi wilayah.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan dokumen dinyatakan lengkap.',
                'supporting' => ['TNW'],
                'chunks' => [
                    ['2026-10-20', 80, 'Pendataan gelombang pertama'],
                    ['2026-11-20', 76, 'Pendataan gelombang kedua'],
                ],
            ],
            [
                'code' => 'PODES-2026',
                'name' => 'Pemutakhiran Data Potensi Desa (PODES) 2026',
                'team' => 'TNW',
                'category' => 'pemutakhiran',
                'period' => 2026,
                'target' => 320,
                'unit' => 'Desa/Kelurahan',
                'start_date' => '2026-10-01',
                'deadline' => '2026-12-20',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Pendataan desa di wilayah kepulauan memerlukan waktu tambahan.',
                'description' => 'Pemutakhiran data potensi desa dan kelurahan untuk mendukung perencanaan pembangunan daerah.',
                'indicator' => 'Jumlah desa/kelurahan yang selesai dimutakhirkan datanya dan lolos validasi.',
                'supporting' => ['TIPDS'],
                'chunks' => [
                    ['2026-10-15', 100, 'Pendataan wilayah daratan'],
                    ['2026-11-10', 110, 'Pendataan wilayah pesisir'],
                    ['2026-11-28', 58, 'Pendataan wilayah kepulauan'],
                ],
            ],
            [
                'code' => 'SUPAS-2026',
                'name' => 'Survei Penduduk Antar Sensus (SUPAS) 2026',
                'team' => 'TSS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 480,
                'unit' => 'Rumah Tangga',
                'start_date' => '2026-11-15',
                'deadline' => '2026-12-10',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Pendataan berjalan, koordinasi dengan pemerintah desa terus dilakukan.',
                'description' => 'Survei penduduk antar sensus untuk memperoleh parameter demografi terkini.',
                'indicator' => 'Jumlah rumah tangga sampel yang selesai didata dan lolos pemeriksaan konsistensi.',
                'supporting' => ['TNW'],
                'chunks' => [
                    ['2026-11-20', 150, 'Pendataan gelombang pertama'],
                    ['2026-11-25', 140, 'Pendataan gelombang kedua'],
                    ['2026-11-30', 112, 'Pendataan wilayah terpencil'],
                ],
            ],
            [
                'code' => 'IPAK-2026',
                'name' => 'Survei Perilaku Anti Korupsi (IPAK) 2026',
                'team' => 'TIPDS',
                'category' => 'survei',
                'period' => 2026,
                'target' => 120,
                'unit' => 'Responden',
                'start_date' => '2026-11-01',
                'deadline' => '2026-12-18',
                'status' => Survey::STATUS_RUNNING,
                'notes' => 'Wawancara responden berjalan lancar, seluruh enumerator aktif.',
                'description' => 'Survei persepsi dan pengalaman masyarakat terkait perilaku anti korupsi di layanan publik.',
                'indicator' => 'Jumlah responden yang menyelesaikan wawancara lengkap.',
                'supporting' => ['TSS'],
                'chunks' => [
                    ['2026-11-15', 40, 'Wawancara responden gelombang pertama'],
                    ['2026-11-28', 56, 'Wawancara responden gelombang kedua'],
                ],
            ],

            // Rencana kegiatan tahun 2027 berdasarkan daftar survei pada spreadsheet sumber data.
            $this->planned('PEMUTAKHIRAN-SAKERNAS-2027-02', 'Pemutakhiran Survei Angkatan Kerja Nasional (SAKERNAS) Februari 2027', 'TSS', 'pemutakhiran', 2027, 640, 'Rumah Tangga', '2027-01-15', '2027-02-28'),
            $this->planned('PEMUTAKHIRAN-SAKERNAS-2027-05', 'Pemutakhiran Survei Angkatan Kerja Nasional (SAKERNAS) Mei 2027', 'TSS', 'pemutakhiran', 2027, 640, 'Rumah Tangga', '2027-04-15', '2027-05-31'),
            $this->planned('PEMUTAKHIRAN-SAKERNAS-2027-08', 'Pemutakhiran Survei Angkatan Kerja Nasional (SAKERNAS) Agustus 2027', 'TSS', 'pemutakhiran', 2027, 640, 'Rumah Tangga', '2027-07-15', '2027-08-31'),
            $this->planned('PEMUTAKHIRAN-SAKERNAS-2027-11', 'Pemutakhiran Survei Angkatan Kerja Nasional (SAKERNAS) November 2027', 'TSS', 'pemutakhiran', 2027, 640, 'Rumah Tangga', '2027-10-15', '2027-11-30'),
            $this->planned('PENDATAAN-SAKERNAS-2027-02', 'Pendataan Survei Angkatan Kerja Nasional (SAKERNAS) Februari 2027', 'TSS', 'pendataan', 2027, 640, 'Rumah Tangga', '2027-02-01', '2027-02-28'),
            $this->planned('PENDATAAN-SAKERNAS-2027-05', 'Pendataan Survei Angkatan Kerja Nasional (SAKERNAS) Mei 2027', 'TSS', 'pendataan', 2027, 640, 'Rumah Tangga', '2027-05-01', '2027-05-31'),
            $this->planned('PENDATAAN-SAKERNAS-2027-08', 'Pendataan Survei Angkatan Kerja Nasional (SAKERNAS) Agustus 2027', 'TSS', 'pendataan', 2027, 640, 'Rumah Tangga', '2027-08-01', '2027-08-31'),
            $this->planned('PENDATAAN-SAKERNAS-2027-11', 'Pendataan Survei Angkatan Kerja Nasional (SAKERNAS) November 2027', 'TSS', 'pendataan', 2027, 640, 'Rumah Tangga', '2027-11-01', '2027-11-30'),
            $this->planned('SERUTI-2027', 'Survei Ekonomi Rumah Tangga Triwulanan (SERUTI) 2027', 'TSP', 'survei', 2027, 960, 'Rumah Tangga', '2027-01-01', '2027-12-15'),
            $this->planned('PEMUTAKHIRAN-SUSENAS-2027-03', 'Pemutakhiran Susenas Maret 2027', 'TSS', 'pemutakhiran', 2027, 700, 'Rumah Tangga', '2027-02-15', '2027-03-31'),
            $this->planned('PEMUTAKHIRAN-SUSENAS-2027-09', 'Pemutakhiran Susenas September 2027', 'TSS', 'pemutakhiran', 2027, 700, 'Rumah Tangga', '2027-08-15', '2027-09-30'),
            $this->planned('PENDATAAN-SUSENAS-2027-03', 'Pendataan Susenas Maret 2027', 'TSS', 'pendataan', 2027, 700, 'Rumah Tangga', '2027-03-01', '2027-03-31'),
            $this->planned('PENDATAAN-SUSENAS-2027-09', 'Pendataan Susenas September 2027', 'TSS', 'pendataan', 2027, 700, 'Rumah Tangga', '2027-09-01', '2027-09-30'),
            $this->planned('PEMUTAKHIRAN-PODES-2027', 'Pemutakhiran Data Perkembangan Desa (PODES) 2027', 'TNW', 'pemutakhiran', 2027, 320, 'Desa/Kelurahan', '2027-10-01', '2027-12-20'),
            $this->planned('IPAK-2027', 'Survei Perilaku Anti Korupsi 2027', 'TIPDS', 'survei', 2027, 120, 'Responden', '2027-10-01', '2027-12-15'),
        ];

        foreach ($surveys as $data) {
            $teamCode = $data['team'];
            $chunks = $data['chunks'] ?? [];
            unset($data['chunks'], $data['supporting'], $data['team']);

            if (isset($data['notes'])) {
                $data['progress_notes'] = $data['notes'];
                unset($data['notes']);
            }

            $realisasi = array_sum(array_map(fn ($chunk) => $chunk[1], $chunks));

            $survey = Survey::updateOrCreate(
                ['code' => $data['code']],
                $data + [
                    'team_id' => $teams[$teamCode],
                    'leader_id' => null,
                    'realisasi' => $realisasi,
                    'created_by' => $admin?->id,
                ]
            );

            $survey->update([
                'team_id' => $teams[$teamCode],
                'leader_id' => $leaders[$teams[$teamCode]]?->id,
            ]);

            $survey->realizations()->delete();

            foreach ($chunks as [$date, $value, $note]) {
                $previous = (float) $survey->realizations()->max('new_total');
                $realization = Realization::create([
                    'survey_id' => $survey->id,
                    'team_id' => $survey->team_id,
                    'user_id' => $leaders[$survey->team_id]?->id ?? $admin?->id,
                    'value' => $value,
                    'previous_total' => $previous,
                    'new_total' => $previous + $value,
                    'realization_date' => $date,
                    'notes' => $note,
                ]);
                $realization->created_at = Carbon::parse($date);
                $realization->save();
            }

            $survey->update(['realisasi' => $realisasi]);
        }

        // Penugasan tim pendukung pada kegiatan survei.
        $supporting = [
            'SUSENAS-2026-03' => ['TIPDS'],
            'SUSENAS-2026-09' => ['TIPDS'],
            'SAKERNAS-2026-02' => ['TIPDS'],
            'SAKERNAS-2026-05' => ['TIPDS'],
            'SAKERNAS-2026-08' => ['TIPDS'],
            'SAKERNAS-2026-11' => ['TIPDS'],
            'SERUTI-2026-Q3' => ['TNW'],
            'SERUTI-2026-Q4' => ['TNW'],
            'PODES-2026' => ['TIPDS'],
            'SUPAS-2026' => ['TNW'],
            'IPAK-2026' => ['TSS'],
        ];

        foreach ($supporting as $code => $teamCodes) {
            $survey = Survey::where('code', $code)->first();
            if (! $survey) {
                continue;
            }

            foreach ($teamCodes as $teamCode) {
                $survey->assignments()->updateOrCreate(
                    ['team_id' => $teams[$teamCode]],
                    ['role' => 'pendukung', 'notes' => 'Mendukung pengolahan dan validasi data.']
                );
            }
        }

        $assessments = [
            ['TSS', 88, 90, 'Dokumen lengkap, pelaporan rutin tepat waktu, dan koordinasi tim berjalan baik.'],
            ['TSP', 82, 78, 'Kualitas data baik, namun beberapa laporan bulanan terlambat diserahkan.'],
            ['TNW', 90, 85, 'Analisis dan validasi data sangat baik serta pelaporan konsisten.'],
            ['TIPDS', 76, 80, 'Pengolahan data baik, perlu peningkatan dokumentasi hasil pemeriksaan.'],
        ];

        foreach ($assessments as [$teamCode, $quality, $reporting, $notes]) {
            QualityAssessment::updateOrCreate(
                ['team_id' => $teams[$teamCode], 'period' => 2026],
                [
                    'quality_score' => $quality,
                    'reporting_score' => $reporting,
                    'assessor_id' => $admin?->id,
                    'notes' => $notes,
                    'assessed_at' => '2026-11-30 10:00:00',
                ]
            );
        }

        $sps = app(SpsService::class);
        foreach ([2026, 2027] as $period) {
            foreach (Team::all() as $team) {
                $result = $sps->calculateTeam($team, $period);
                PerformanceScore::updateOrCreate(
                    ['team_id' => $team->id, 'period' => $period, 'category' => 'all'],
                    [
                        'target_score' => $result['target_score'] ?? 0,
                        'time_score' => $result['time_score'],
                        'quality_score' => $result['quality_score'],
                        'reporting_score' => $result['reporting_score'],
                        'sps' => $result['sps'] ?? 0,
                        'performance_status' => $result['status'],
                        'is_eligible' => $result['eligible'],
                        'components_used' => $result['components_used'],
                        'details' => ['surveys' => $result['surveys']],
                        'calculated_by' => $admin?->id,
                        'calculated_at' => now(),
                    ]
                );
            }
        }

        ActivityLog::create([
            'user_id' => $admin?->id,
            'action' => 'system.seeded',
            'description' => 'Data awal aplikasi dimuat dari daftar survei BPS Kabupaten Nunukan.',
            'properties' => ['surveys' => Survey::count(), 'source' => 'Daftar survei BPS Kabupaten Nunukan'],
            'ip_address' => '127.0.0.1',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function planned(string $code, string $name, string $team, string $category, int $period, int $target, string $unit, string $start, string $deadline): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'team' => $team,
            'category' => $category,
            'period' => $period,
            'target' => $target,
            'unit' => $unit,
            'start_date' => $start,
            'deadline' => $deadline,
            'status' => Survey::STATUS_PLANNED,
            'notes' => 'Kegiatan terjadwal. Target dan jadwal dapat disesuaikan oleh administrator.',
            'description' => 'Kegiatan '.$name.' sesuai daftar survei yang dilaksanakan BPS Kabupaten Nunukan.',
            'indicator' => 'Jumlah '.strtolower($unit).' yang selesai didata dan lolos pemeriksaan konsistensi.',
            'supporting' => [],
        ];
    }
}
