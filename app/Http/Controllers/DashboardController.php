<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\Team;
use App\Services\SpsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, SpsService $sps)
    {
        $user = $request->user();
        $period = (int) $request->input('period', now()->year);

        $periods = Survey::periodOptions();
        if (! $periods->contains($period)) {
            $periods = $periods->push($period)->sortDesc()->values();
        }

        $base = Survey::query()->forUser($user)->forPeriod($period);

        $totalSurveys = (clone $base)->count();
        $runningSurveys = (clone $base)->filterStatus('running')->count();
        $completedSurveys = (clone $base)->where('status', Survey::STATUS_COMPLETED)->count();
        $lateSurveys = (clone $base)->filterStatus('late')->count();

        $totals = (clone $base)
            ->where('status', '!=', Survey::STATUS_CANCELLED)
            ->selectRaw('COALESCE(SUM(target), 0) as total_target, COALESCE(SUM(CASE WHEN realisasi < target THEN realisasi ELSE target END), 0) as total_realisasi')
            ->first();

        $totalTarget = (float) ($totals->total_target ?? 0);
        $totalRealisasi = (float) ($totals->total_realisasi ?? 0);
        $overallProgress = $totalTarget > 0 ? round(($totalRealisasi / $totalTarget) * 100, 2) : 0.0;

        $totalTeams = Team::query()->active()->count();

        $latestSurveys = (clone $base)
            ->with(['team'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $attention = (clone $base)
            ->with(['team'])
            ->whereNotIn('status', [Survey::STATUS_COMPLETED, Survey::STATUS_CANCELLED])
            ->get()
            ->map(function (Survey $survey) {
                $days = $survey->days_remaining;

                if ($survey->is_overdue) {
                    $severity = 1;
                    $reason = 'Melewati deadline '.abs($days ?? 0).' hari';
                } elseif ($survey->is_behind_schedule) {
                    $severity = 2;
                    $reason = 'Realisasi di bawah jadwal ('.percent_id($survey->progress_percent).' dari '.percent_id($survey->expected_percent).')';
                } elseif ($days !== null && $days <= 14) {
                    $severity = 3;
                    $reason = 'Deadline dalam '.$days.' hari';
                } elseif ($survey->deadline && $survey->deadline->isPast()) {
                    $severity = 4;
                    $reason = 'Belum mencapai target';
                } else {
                    return null;
                }

                return [
                    'survey' => $survey,
                    'severity' => $severity,
                    'reason' => $reason,
                ];
            })
            ->filter()
            ->sortBy('severity')
            ->take(6)
            ->values();

        $teamProgress = Team::query()
            ->active()
            ->withSum(['surveys as period_target' => function ($query) use ($period) {
                $query->where('period', $period)->where('status', '!=', Survey::STATUS_CANCELLED);
            }], 'target')
            ->withSum(['surveys as period_realisasi' => function ($query) use ($period) {
                $query->where('period', $period)->where('status', '!=', Survey::STATUS_CANCELLED);
            }], 'realisasi')
            ->orderByDesc('period_target')
            ->get()
            ->filter(fn (Team $team) => (float) $team->period_target > 0)
            ->map(function (Team $team) {
                $target = (float) $team->period_target;
                $realisasi = min((float) $team->period_realisasi, $target);

                return [
                    'team' => $team,
                    'target' => $target,
                    'realisasi' => $realisasi,
                    'percent' => $target > 0 ? round(($realisasi / $target) * 100, 1) : 0,
                ];
            })
            ->values();

        $leaderboard = collect($sps->calculateAll($period))
            ->where('eligible', true)
            ->take(3)
            ->values();

        $nearestDeadline = (clone $base)
            ->whereNotIn('status', [Survey::STATUS_COMPLETED, Survey::STATUS_CANCELLED])
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', now()->toDateString())
            ->orderBy('deadline')
            ->first();

        return view('dashboard', compact(
            'period',
            'periods',
            'totalSurveys',
            'totalTeams',
            'runningSurveys',
            'completedSurveys',
            'lateSurveys',
            'totalTarget',
            'totalRealisasi',
            'overallProgress',
            'latestSurveys',
            'attention',
            'teamProgress',
            'leaderboard',
            'nearestDeadline'
        ));
    }
}
