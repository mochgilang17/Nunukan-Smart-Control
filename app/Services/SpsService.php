<?php

namespace App\Services;

use App\Models\PerformanceIndicator;
use App\Models\QualityAssessment;
use App\Models\Survey;
use App\Models\Team;

class SpsService
{
    public const STATUS_LABELS = [
        'excellent' => 'Excellent',
        'very_good' => 'Very Good',
        'good' => 'Good',
        'needs_improvement' => 'Needs Improvement',
        'poor' => 'Poor',
    ];

    /**
     * Bobot indikator (fraksi 0-1) yang aktif di database.
     *
     * @return array<string, float>
     */
    public function weights(): array
    {
        $weights = PerformanceIndicator::query()
            ->where('is_active', true)
            ->pluck('weight', 'code')
            ->map(fn ($weight) => (float) $weight)
            ->all();

        return [
            PerformanceIndicator::CODE_TARGET => $weights[PerformanceIndicator::CODE_TARGET] ?? 0.50,
            PerformanceIndicator::CODE_TIME => $weights[PerformanceIndicator::CODE_TIME] ?? 0.25,
            PerformanceIndicator::CODE_QUALITY => $weights[PerformanceIndicator::CODE_QUALITY] ?? 0.15,
            PerformanceIndicator::CODE_REPORTING => $weights[PerformanceIndicator::CODE_REPORTING] ?? 0.10,
        ];
    }

    public static function statusFor(float $sps, bool $eligible = true): string
    {
        if (! $eligible) {
            return 'not_rated';
        }

        return match (true) {
            $sps >= 90 => 'excellent',
            $sps >= 80 => 'very_good',
            $sps >= 70 => 'good',
            $sps >= 60 => 'needs_improvement',
            default => 'poor',
        };
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Belum Dinilai';
    }

    /**
     * Hitung Smart Performance Score satu tim untuk periode & kategori tertentu.
     *
     * @return array<string, mixed>
     */
    public function calculateTeam(Team $team, int $period, string $category = 'all'): array
    {
        $weights = $this->weights();

        $surveys = Survey::query()
            ->with(['assignments', 'realizations'])
            ->where('period', $period)
            ->forCategory($category === 'all' ? null : $category)
            ->where('status', '!=', Survey::STATUS_CANCELLED)
            ->where(function ($query) use ($team) {
                $query->where('team_id', $team->id)
                    ->orWhereHas('assignments', fn ($assignment) => $assignment->where('team_id', $team->id));
            })
            ->orderBy('deadline')
            ->get();

        $targetTotal = (float) $surveys->sum('target');
        $realizationTotal = (float) $surveys->sum(fn (Survey $survey) => min($survey->realisasi, $survey->target));

        $targetScore = $targetTotal > 0 ? round(min(100, ($realizationTotal / $targetTotal) * 100), 2) : null;

        $timeWeighted = 0.0;
        $timeWeight = 0.0;
        $surveyDetails = [];

        $today = now()->startOfDay();

        foreach ($surveys as $survey) {
            $detail = [
                'id' => $survey->id,
                'code' => $survey->code,
                'name' => $survey->name,
                'target' => (float) $survey->target,
                'realization' => (float) $survey->realisasi,
                'progress' => $survey->progress_percent,
                'expected' => $survey->expected_percent,
                'status' => $survey->display_status,
                'time_score' => null,
                'time_weight' => 0.0,
                'note' => null,
            ];

            if ($survey->target > 0 && $survey->start_date && $survey->deadline) {
                $durationDays = max(1, (int) $survey->start_date->diffInDays($survey->deadline));
                $actual = min(100, ($survey->realisasi / $survey->target) * 100);

                if ($today->lt($survey->start_date)) {
                    $detail['note'] = 'Belum memasuki jadwal pelaksanaan';
                } else {
                    $timeScore = null;

                    if ($survey->status === Survey::STATUS_COMPLETED) {
                        $completed = $survey->completed_at ?: $survey->deadline;

                        if ($completed->lte($survey->deadline)) {
                            $timeScore = 100.0;
                            $detail['note'] = 'Selesai tepat waktu';
                        } else {
                            $lateDays = $survey->deadline->diffInDays($completed);
                            $timeScore = max(0, round(100 - (($lateDays / $durationDays) * 100), 2));
                            $detail['note'] = 'Selesai '.$lateDays.' hari setelah deadline';
                        }
                    } elseif ($today->gt($survey->deadline)) {
                        $timeScore = round($actual, 2);
                        $detail['note'] = 'Melewati deadline, capaian menjadi nilai ketepatan waktu';
                    } else {
                        $elapsed = min($durationDays, max(0, (int) $survey->start_date->diffInDays($today)));
                        $expected = ($elapsed / $durationDays) * 100;

                        if ($expected > 0) {
                            $timeScore = round(min(100, ($actual / $expected) * 100), 2);
                            $detail['note'] = 'Progres aktual dibandingkan jadwal linier';
                        } else {
                            $detail['note'] = 'Hari pertama pelaksanaan';
                        }
                    }

                    if ($timeScore !== null) {
                        $weight = (float) $survey->target;
                        $timeWeighted += $timeScore * $weight;
                        $timeWeight += $weight;
                        $detail['time_score'] = $timeScore;
                        $detail['time_weight'] = $weight;
                    }
                }
            } else {
                $detail['note'] = 'Tanggal pelaksanaan atau target belum lengkap';
            }

            $surveyDetails[] = $detail;
        }

        $timeScore = $timeWeight > 0 ? round($timeWeighted / $timeWeight, 2) : null;

        $assessment = QualityAssessment::query()
            ->where('team_id', $team->id)
            ->where('period', $period)
            ->first();

        $qualityScore = $assessment ? (float) $assessment->quality_score : null;
        $reportingScore = $assessment ? (float) $assessment->reporting_score : null;

        $components = [];
        $weightUsed = 0.0;
        $weightedSum = 0.0;

        if ($targetScore !== null) {
            $components[PerformanceIndicator::CODE_TARGET] = $weights[PerformanceIndicator::CODE_TARGET];
            $weightUsed += $weights[PerformanceIndicator::CODE_TARGET];
            $weightedSum += $targetScore * $weights[PerformanceIndicator::CODE_TARGET];
        }

        if ($timeScore !== null) {
            $components[PerformanceIndicator::CODE_TIME] = $weights[PerformanceIndicator::CODE_TIME];
            $weightUsed += $weights[PerformanceIndicator::CODE_TIME];
            $weightedSum += $timeScore * $weights[PerformanceIndicator::CODE_TIME];
        }

        if ($qualityScore !== null) {
            $components[PerformanceIndicator::CODE_QUALITY] = $weights[PerformanceIndicator::CODE_QUALITY];
            $weightUsed += $weights[PerformanceIndicator::CODE_QUALITY];
            $weightedSum += $qualityScore * $weights[PerformanceIndicator::CODE_QUALITY];
        }

        if ($reportingScore !== null) {
            $components[PerformanceIndicator::CODE_REPORTING] = $weights[PerformanceIndicator::CODE_REPORTING];
            $weightUsed += $weights[PerformanceIndicator::CODE_REPORTING];
            $weightedSum += $reportingScore * $weights[PerformanceIndicator::CODE_REPORTING];
        }

        $eligible = $surveys->count() > 0 && $targetTotal > 0 && $weightUsed > 0;

        $sps = $eligible && $weightUsed > 0
            ? round($weightedSum / $weightUsed, 2)
            : null;

        return [
            'team_id' => $team->id,
            'team' => $team,
            'period' => $period,
            'category' => $category,
            'surveys_count' => $surveys->count(),
            'target_total' => round($targetTotal, 2),
            'realization_total' => round($realizationTotal, 2),
            'achievement' => $targetScore,
            'target_score' => $targetScore,
            'time_score' => $timeScore,
            'quality_score' => $qualityScore,
            'reporting_score' => $reportingScore,
            'sps' => $sps,
            'status' => self::statusFor($sps ?? 0, $eligible),
            'status_label' => $eligible ? self::statusLabel(self::statusFor($sps ?? 0)) : 'Belum Dinilai',
            'eligible' => $eligible,
            'components_used' => $components,
            'weight_used' => round($weightUsed, 4),
            'assessment' => $assessment,
            'surveys' => $surveyDetails,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function calculateAll(int $period, string $category = 'all', bool $onlyActive = true): array
    {
        $teams = Team::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();

        $results = $teams->map(fn (Team $team) => $this->calculateTeam($team, $period, $category))->all();

        usort($results, function (array $a, array $b) {
            if ($a['eligible'] !== $b['eligible']) {
                return $a['eligible'] ? -1 : 1;
            }

            return ($b['sps'] ?? 0) <=> ($a['sps'] ?? 0);
        });

        return $results;
    }
}
