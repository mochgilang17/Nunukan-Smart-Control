<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\Team;
use App\Services\SpsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OneDashboardController extends Controller
{
    public function index(Request $request, SpsService $sps)
    {
        $user = $request->user();
        $period = (int) $request->input('period', now()->year);
        $periods = Survey::periodOptions();

        if (! $periods->contains($period)) {
            $periods = $periods->push($period)->sortDesc()->values();
        }

        $surveys = Survey::query()
            ->forUser($user)
            ->forPeriod($period)
            ->where('status', '!=', Survey::STATUS_CANCELLED)
            ->with(['team'])
            ->get();

        $healthCounts = [
            'green' => 0,
            'blue' => 0,
            'yellow' => 0,
            'red' => 0,
            'gray' => 0,
        ];

        foreach ($surveys as $survey) {
            $healthCounts[$this->healthFor($survey)]++;
        }

        $teams = Team::query()
            ->active()
            ->with('leader')
            ->when(! $user->isExecutive(), fn ($query) => $query->whereKey($user->team_id))
            ->orderBy('name')
            ->get();

        $scores = collect($sps->calculateAll($period))->keyBy('team_id');

        $teamRows = $teams->map(function (Team $team) use ($period, $scores) {
            $teamSurveys = $this->teamSurveys($team, $period);
            $target = (float) $teamSurveys->sum('target');
            $realisasi = (float) $teamSurveys->sum(fn (Survey $survey) => min($survey->realisasi, $survey->target));
            $health = $teamSurveys->map(fn (Survey $survey) => $this->healthFor($survey));
            $score = $scores->get($team->id);

            return [
                'team' => $team,
                'total' => $teamSurveys->count(),
                'completed' => $health->filter(fn ($status) => $status === 'green')->count(),
                'running' => $health->filter(fn ($status) => $status === 'blue')->count(),
                'late' => $health->filter(fn ($status) => $status === 'red')->count(),
                'attention' => $health->filter(fn ($status) => in_array($status, ['yellow', 'gray'], true))->count(),
                'target' => $target,
                'realisasi' => $realisasi,
                'percent' => $target > 0 ? round(($realisasi / $target) * 100, 1) : null,
                'quality' => $score['quality_score'] ?? null,
                'time' => $score['time_score'] ?? null,
            ];
        });

        $totalTarget = (float) $teamRows->sum('target');
        $totalRealisasi = (float) $teamRows->sum('realisasi');

        $totalRow = [
            'total' => (int) $teamRows->sum('total'),
            'completed' => (int) $teamRows->sum('completed'),
            'running' => (int) $teamRows->sum('running'),
            'late' => (int) $teamRows->sum('late'),
            'attention' => (int) $teamRows->sum('attention'),
            'target' => $totalTarget,
            'realisasi' => $totalRealisasi,
            'percent' => $totalTarget > 0 ? round(($totalRealisasi / $totalTarget) * 100, 1) : null,
        ];

        $priorities = $surveys
            ->map(function (Survey $survey) {
                $health = $this->healthFor($survey);

                if (! in_array($health, ['red', 'yellow', 'gray'], true)) {
                    return null;
                }

                return [
                    'survey' => $survey,
                    'health' => $health,
                    'reason' => $this->reasonFor($survey, $health),
                ];
            })
            ->filter()
            ->sortBy(fn (array $item) => array_search($item['health'], ['red', 'yellow', 'gray'], true))
            ->take(8)
            ->values();

        $workPlan = config('work_plan');
        $workPlanTeams = collect($workPlan['teams'] ?? [])->map(function (array $team) {
            $team['employee_count'] = count($team['employees'] ?? []);
            $team['duty_count'] = collect($team['employees'] ?? [])
                ->sum(fn (array $employee) => count($employee['duties'] ?? []));

            return $team;
        });

        $totalEmployees = (int) $workPlanTeams->sum('employee_count');
        $totalDuties = (int) $workPlanTeams->sum('duty_count');
        $healthOptions = config('one_dashboard.health');
        $aspects = config('one_dashboard.aspects');
        $weeklyMechanism = config('one_dashboard.weekly_mechanism');
        $rules = config('one_dashboard.rules');
        $purpose = config('one_dashboard.purpose');

        return view('one-dashboard.index', compact(
            'period',
            'periods',
            'surveys',
            'healthCounts',
            'healthOptions',
            'teamRows',
            'totalRow',
            'priorities',
            'aspects',
            'weeklyMechanism',
            'rules',
            'purpose',
            'workPlan',
            'workPlanTeams',
            'totalEmployees',
            'totalDuties'
        ));
    }

    public function assignments(Request $request)
    {
        $workPlan = config('work_plan');
        $allTeams = collect($workPlan['teams'] ?? [])->map(fn (array $team) => $this->withWorkPlanCounts($team));
        $q = trim((string) $request->input('q'));
        $teamCode = (string) $request->input('team');

        $teams = $allTeams;

        if ($teamCode !== '') {
            $teams = $teams->where('code', $teamCode)->values();
        }

        if ($q !== '') {
            $needle = mb_strtolower($q);

            $teams = $teams
                ->map(function (array $team) use ($needle) {
                    $employeeRows = collect($team['employees'] ?? [])
                        ->filter(function (array $employee) use ($needle) {
                            $haystack = mb_strtolower(implode(' ', [
                                $employee['name'] ?? '',
                                $employee['role'] ?? '',
                                implode(' ', $employee['duties'] ?? []),
                            ]));

                            return str_contains($haystack, $needle);
                        })
                        ->values()
                        ->all();

                    $team['employees'] = $employeeRows;

                    return $this->withWorkPlanCounts($team);
                })
                ->filter(fn (array $team) => $team['employee_count'] > 0)
                ->values();
        }

        $totalEmployees = (int) $allTeams->sum('employee_count');
        $totalDuties = (int) $allTeams->sum('duty_count');

        return view('one-dashboard.assignments', compact(
            'workPlan',
            'allTeams',
            'teams',
            'q',
            'teamCode',
            'totalEmployees',
            'totalDuties'
        ));
    }

    /**
     * @return Collection<int, Survey>
     */
    private function teamSurveys(Team $team, int $period): Collection
    {
        return Survey::query()
            ->forPeriod($period)
            ->where('status', '!=', Survey::STATUS_CANCELLED)
            ->where(function ($query) use ($team) {
                $query->where('team_id', $team->id)
                    ->orWhereHas('assignments', fn ($assignment) => $assignment->where('team_id', $team->id));
            })
            ->get();
    }

    private function healthFor(Survey $survey): string
    {
        if ($survey->status === Survey::STATUS_COMPLETED) {
            return 'green';
        }

        if ($survey->status === Survey::STATUS_CANCELLED) {
            return 'gray';
        }

        if ($survey->is_overdue) {
            return 'red';
        }

        $days = $survey->days_remaining;

        if ($days !== null && $days >= 0 && $days <= 3) {
            return 'yellow';
        }

        if ($survey->updated_at && $survey->updated_at->lt(now()->subDays(7))) {
            return 'gray';
        }

        return 'blue';
    }

    private function reasonFor(Survey $survey, string $health): string
    {
        if ($health === 'red') {
            return 'Melewati deadline '.abs($survey->days_remaining ?? 0).' hari';
        }

        if ($health === 'yellow') {
            return $survey->days_remaining === 0
                ? 'Deadline hari ini'
                : 'Deadline dalam '.$survey->days_remaining.' hari';
        }

        if ($health === 'gray') {
            return 'Tidak diperbarui lebih dari 7 hari';
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $team
     * @return array<string, mixed>
     */
    private function withWorkPlanCounts(array $team): array
    {
        $team['employee_count'] = count($team['employees'] ?? []);
        $team['duty_count'] = collect($team['employees'] ?? [])
            ->sum(fn (array $employee) => count($employee['duties'] ?? []));

        return $team;
    }
}
