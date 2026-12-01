<?php

namespace App\Services;

use App\Models\Realization;
use App\Models\Survey;
use App\Models\User;
use Carbon\Carbon;

class ReportService
{
    public function __construct(private SpsService $sps) {}

    /**
     * @return array<string, mixed>
     */
    public function build(int $period, string $category, ?int $teamId, User $user): array
    {
        if (! $user->isExecutive()) {
            $teamId = $user->team_id;
        }

        $surveyQuery = Survey::query()
            ->forPeriod($period)
            ->forCategory($category)
            ->when($teamId, fn ($query, $id) => $query->where(function ($inner) use ($id) {
                $inner->where('team_id', $id)
                    ->orWhereHas('assignments', fn ($assignment) => $assignment->where('team_id', $id));
            }))
            ->when(! $user->isExecutive(), fn ($query) => $query->forUser($user))
            ->where('status', '!=', Survey::STATUS_CANCELLED);

        $surveys = (clone $surveyQuery)
            ->with(['team', 'leader'])
            ->orderBy('deadline')
            ->get();

        $results = collect($this->sps->calculateAll($period, $category))
            ->when($teamId, fn ($collection) => $collection->where('team_id', $teamId))
            ->when(! $user->isExecutive(), fn ($collection) => $collection->where('team_id', $user->team_id))
            ->values();

        $targetTotal = (float) $surveys->sum('target');
        $realizationTotal = (float) $surveys->sum(fn (Survey $survey) => min($survey->realisasi, $survey->target));

        $monthlyRaw = Realization::query()
            ->whereIn('survey_id', (clone $surveyQuery)->select('id'))
            ->selectRaw('MONTH(realization_date) as month, SUM(value) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = collect(range(1, 12))->map(function (int $month) use ($monthlyRaw) {
            return [
                'month' => $month,
                'label' => Carbon::create(now()->year, $month, 1)->locale('id')->translatedFormat('M'),
                'value' => (float) ($monthlyRaw[$month] ?? 0),
            ];
        });

        $cumulative = 0.0;
        $monthly = $months->map(function (array $month) use (&$cumulative) {
            $cumulative += $month['value'];
            $month['cumulative'] = $cumulative;

            return $month;
        });

        $completed = $surveys->where('status', Survey::STATUS_COMPLETED)->values();
        $late = $surveys->filter(fn (Survey $survey) => $survey->is_overdue)->values();

        $teamChart = $results
            ->filter(fn (array $result) => $result['eligible'])
            ->map(fn (array $result) => [
                'name' => $result['team']->name,
                'short' => $result['team']->code,
                'target' => $result['target_total'],
                'realization' => $result['realization_total'],
            ])
            ->values();

        return [
            'period' => $period,
            'category' => $category,
            'teamId' => $teamId,
            'surveys' => $surveys,
            'results' => $results,
            'targetTotal' => $targetTotal,
            'realizationTotal' => $realizationTotal,
            'achievement' => $targetTotal > 0 ? round(($realizationTotal / $targetTotal) * 100, 2) : 0,
            'completed' => $completed,
            'late' => $late,
            'monthly' => $monthly,
            'teamChart' => $teamChart,
        ];
    }
}
