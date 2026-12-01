<?php

namespace App\Http\Controllers;

use App\Models\PerformanceIndicator;
use App\Models\PerformanceScore;
use App\Models\Survey;
use App\Services\ActivityLogger;
use App\Services\SpsService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request, SpsService $sps)
    {
        $period = (int) $request->input('period', now()->year);
        $category = $request->input('category', 'all');

        if (! array_key_exists($category, Survey::CATEGORIES) && $category !== 'all') {
            $category = 'all';
        }

        $periods = Survey::periodOptions();
        $results = collect($sps->calculateAll($period, $category));
        $eligible = $results->where('eligible', true)->values();
        $ineligible = $results->where('eligible', false)->values();

        $best = $eligible->first();
        $needsImprovement = $eligible->count() > 1 ? $eligible->last() : null;

        $indicators = PerformanceIndicator::query()->orderBy('id')->get();

        return view('leaderboard.index', compact(
            'period',
            'category',
            'periods',
            'eligible',
            'ineligible',
            'best',
            'needsImprovement',
            'indicators'
        ));
    }

    public function refresh(Request $request, SpsService $sps)
    {
        $period = (int) $request->input('period', now()->year);
        $category = $request->input('category', 'all');
        $results = $sps->calculateAll($period, $category);

        foreach ($results as $result) {
            PerformanceScore::updateOrCreate(
                ['team_id' => $result['team_id'], 'period' => $period, 'category' => $category],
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
                    'calculated_by' => $request->user()->id,
                    'calculated_at' => now(),
                ]
            );
        }

        ActivityLogger::log(
            'sps.refreshed',
            'Menghitung ulang Smart Performance Score periode '.$period.'.',
            null,
            ['period' => $period, 'category' => $category, 'teams' => count($results)]
        );

        return redirect()->route('leaderboard.index', ['period' => $period, 'category' => $category])
            ->with('success', 'Smart Performance Score berhasil dihitung ulang dan disimpan.');
    }
}
