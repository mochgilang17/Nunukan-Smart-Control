<?php

namespace Tests\Feature;

use App\Models\PerformanceIndicator;
use App\Models\Survey;
use App\Models\Team;
use App\Services\SpsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sps_is_calculated_and_missing_components_are_renormalized(): void
    {
        foreach ([
            ['code' => PerformanceIndicator::CODE_TARGET, 'name' => 'Pencapaian Target', 'weight' => 0.50],
            ['code' => PerformanceIndicator::CODE_TIME, 'name' => 'Ketepatan Waktu', 'weight' => 0.25],
            ['code' => PerformanceIndicator::CODE_QUALITY, 'name' => 'Kualitas Hasil', 'weight' => 0.15],
            ['code' => PerformanceIndicator::CODE_REPORTING, 'name' => 'Kedisiplinan Pelaporan', 'weight' => 0.10],
        ] as $indicator) {
            PerformanceIndicator::create($indicator + ['is_active' => true]);
        }

        $team = Team::create([
            'code' => 'TSS',
            'name' => 'Tim Statistik Sosial',
            'is_active' => true,
        ]);

        Survey::create([
            'code' => 'SPS-TEST-01',
            'name' => 'Kegiatan Uji Perhitungan',
            'team_id' => $team->id,
            'target' => 100,
            'realisasi' => 100,
            'unit' => 'Unit',
            'start_date' => now()->subDays(10),
            'deadline' => now()->addDays(10),
            'status' => Survey::STATUS_RUNNING,
            'category' => 'survei',
            'period' => 2026,
        ]);

        $result = app(SpsService::class)->calculateTeam($team, 2026);

        $this->assertTrue($result['eligible']);
        $this->assertSame(100.0, (float) $result['target_score']);
        $this->assertSame(100.0, (float) $result['time_score']);
        $this->assertNull($result['quality_score']);
        $this->assertNull($result['reporting_score']);
        $this->assertSame(0.75, (float) $result['weight_used']);
        $this->assertSame(100.0, (float) $result['sps']);
        $this->assertSame('excellent', $result['status']);
    }

    public function test_team_without_surveys_is_not_rated(): void
    {
        $team = Team::create([
            'code' => 'TUK',
            'name' => 'Tim Tanpa Kegiatan',
            'is_active' => true,
        ]);

        $result = app(SpsService::class)->calculateTeam($team, 2026);

        $this->assertFalse($result['eligible']);
        $this->assertNull($result['sps']);
        $this->assertSame('not_rated', $result['status']);
        $this->assertSame('Belum Dinilai', $result['status_label']);
    }
}
