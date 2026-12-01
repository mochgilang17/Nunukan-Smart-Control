<?php

namespace App\Http\Controllers;

use App\Models\PerformanceIndicator;
use App\Models\QualityAssessment;
use App\Models\Realization;
use App\Models\Survey;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SpsService;
use App\Services\SurveyProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SurveyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'team_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:planned,running,completed,late,cancelled'],
            'category' => ['nullable', 'string', 'max:40'],
            'period' => ['nullable', 'integer'],
        ]);

        $surveys = Survey::query()
            ->forUser($user)
            ->with(['team', 'leader'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('code', 'like', '%'.$q.'%')
                        ->orWhere('description', 'like', '%'.$q.'%');
                });
            })
            ->when($filters['team_id'] ?? null, fn ($query, $teamId) => $query->where('team_id', $teamId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->filterStatus($status))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['period'] ?? null, fn ($query, $period) => $query->where('period', $period))
            ->orderByRaw('CASE WHEN status = ? THEN 1 WHEN status = ? THEN 1 ELSE 0 END', [Survey::STATUS_COMPLETED, Survey::STATUS_CANCELLED])
            ->orderBy('deadline')
            ->paginate(12)
            ->withQueryString();

        $teams = Team::query()->active()->orderBy('name')->get();
        $periods = Survey::periodOptions();

        return view('surveys.index', compact('surveys', 'teams', 'periods', 'filters'));
    }

    public function create()
    {
        $teams = Team::query()->active()->with('leader')->orderBy('name')->get();
        $leaders = User::query()->whereIn('role', [User::ROLE_KETUA_TIM, User::ROLE_SUPER_ADMIN])->where('is_active', true)->orderBy('name')->get();
        $periods = Survey::periodOptions();
        $survey = new Survey([
            'period' => now()->year,
            'status' => Survey::STATUS_PLANNED,
            'category' => 'survei',
            'target' => 0,
            'realisasi' => 0,
            'unit' => 'Rumah Tangga',
        ]);
        $supportingIds = [];

        return view('surveys.create', compact('teams', 'leaders', 'periods', 'survey', 'supportingIds'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        $survey = DB::transaction(function () use ($data, $request) {
            $survey = Survey::create([
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'team_id' => $data['team_id'],
                'leader_id' => $data['leader_id'] ?? null,
                'target' => $data['target'],
                'realisasi' => 0,
                'unit' => $data['unit'],
                'indicator' => $data['indicator'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'status' => $data['status'],
                'completed_at' => $data['status'] === Survey::STATUS_COMPLETED ? now()->toDateString() : null,
                'category' => $data['category'],
                'period' => $data['period'],
                'progress_notes' => $data['progress_notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $this->syncAssignments($survey, $data['supporting_teams'] ?? []);

            $initial = (float) ($data['initial_realisasi'] ?? 0);
            if ($initial > 0) {
                Realization::create([
                    'survey_id' => $survey->id,
                    'team_id' => $survey->team_id,
                    'user_id' => $request->user()->id,
                    'value' => $initial,
                    'previous_total' => 0,
                    'new_total' => $initial,
                    'realization_date' => now()->toDateString(),
                    'notes' => 'Realisasi awal saat kegiatan dibuat.',
                ]);

                $survey->update(['realisasi' => $initial]);
            }

            return $survey;
        });

        ActivityLogger::log('survey.created', 'Menambahkan kegiatan survei '.$survey->name.'.', $survey, ['code' => $survey->code]);

        return redirect()->route('surveys.show', $survey)->with('success', 'Kegiatan survei berhasil ditambahkan.');
    }

    public function show(Request $request, Survey $survey, SpsService $sps)
    {
        $this->authorizeView($request->user(), $survey);

        $survey->load(['team.leader', 'leader', 'creator', 'realizations.user', 'realizations.team', 'assignments.team', 'qualityAssessments.assessor']);

        $teamScore = null;
        if ($survey->team) {
            $teamScore = $sps->calculateTeam($survey->team, $survey->period);
        }

        $assessment = $survey->team
            ? QualityAssessment::where('team_id', $survey->team->id)->where('period', $survey->period)->first()
            : null;

        $indicators = PerformanceIndicator::query()->orderBy('id')->get();

        return view('surveys.show', compact('survey', 'teamScore', 'assessment', 'indicators'));
    }

    public function edit(Survey $survey)
    {
        $teams = Team::query()->active()->orderBy('name')->get();
        $leaders = User::query()->whereIn('role', [User::ROLE_KETUA_TIM, User::ROLE_SUPER_ADMIN])->where('is_active', true)->orderBy('name')->get();
        $periods = Survey::periodOptions();
        $supportingIds = $survey->assignments()->pluck('team_id')->all();

        return view('surveys.edit', compact('survey', 'teams', 'leaders', 'periods', 'supportingIds'));
    }

    public function update(Request $request, Survey $survey)
    {
        $data = $this->validatedData($request, $survey);

        DB::transaction(function () use ($data, $survey) {
            $survey->update([
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'team_id' => $data['team_id'],
                'leader_id' => $data['leader_id'] ?? null,
                'target' => $data['target'],
                'unit' => $data['unit'],
                'indicator' => $data['indicator'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'status' => $data['status'],
                'completed_at' => $data['status'] === Survey::STATUS_COMPLETED
                    ? ($survey->completed_at ?: now()->toDateString())
                    : null,
                'category' => $data['category'],
                'period' => $data['period'],
                'progress_notes' => $data['progress_notes'] ?? null,
            ]);

            $this->syncAssignments($survey, $data['supporting_teams'] ?? []);
        });

        ActivityLogger::log('survey.updated', 'Memperbarui kegiatan survei '.$survey->name.'.', $survey);

        return redirect()->route('surveys.show', $survey)->with('success', 'Kegiatan survei berhasil diperbarui.');
    }

    public function destroy(Request $request, Survey $survey)
    {
        $name = $survey->name;
        $survey->delete();

        ActivityLogger::log('survey.deleted', 'Menghapus kegiatan survei '.$name.'.', $survey, ['code' => $survey->code]);

        return redirect()->route('surveys.index')->with('success', 'Kegiatan survei berhasil dihapus.');
    }

    public function updateNotes(Request $request, Survey $survey)
    {
        $this->authorizeUpdate($request->user(), $survey);

        $data = $request->validate([
            'progress_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'progress_notes.max' => 'Catatan perkembangan maksimal 2000 karakter.',
        ]);

        $survey->update(['progress_notes' => $data['progress_notes'] ?? null]);

        ActivityLogger::log('survey.notes_updated', 'Memperbarui catatan perkembangan '.$survey->name.'.', $survey);

        return redirect()->route('surveys.show', $survey)->with('success', 'Catatan perkembangan berhasil disimpan.');
    }

    public function markCompleted(Request $request, Survey $survey, SurveyProgressService $service)
    {
        abort_unless($survey->canBeUpdatedBy($request->user()), 403);
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isKetuaTim(), 403);

        $service->markCompleted($survey, $request->user());

        return redirect()->route('surveys.show', $survey)->with('success', 'Kegiatan berhasil ditandai sebagai selesai.');
    }

    public function reopen(Request $request, Survey $survey, SurveyProgressService $service)
    {
        $service->reopen($survey);

        return redirect()->route('surveys.show', $survey)->with('success', 'Kegiatan dibuka kembali dan dapat diperbarui.');
    }

    private function validatedData(Request $request, ?Survey $survey = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('surveys', 'code')->ignore($survey?->id)],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'team_id' => ['required', 'exists:teams,id'],
            'leader_id' => ['nullable', 'exists:users,id'],
            'target' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'initial_realisasi' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'unit' => ['required', 'string', 'max:40'],
            'indicator' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,running,completed,cancelled'],
            'category' => ['required', 'in:survei,sensus,pemutakhiran,pendataan,lainnya'],
            'period' => ['required', 'integer', 'min:2020', 'max:2100'],
            'progress_notes' => ['nullable', 'string', 'max:2000'],
            'supporting_teams' => ['nullable', 'array'],
            'supporting_teams.*' => ['integer', 'exists:teams,id'],
        ], [
            'code.unique' => 'Kode survei sudah digunakan.',
            'deadline.after_or_equal' => 'Deadline tidak boleh sebelum tanggal mulai.',
            'team_id.required' => 'Tim penanggung jawab wajib dipilih.',
            'target.required' => 'Target kegiatan wajib diisi.',
        ]);
    }

    /**
     * @param  array<int, int|string>  $teamIds
     */
    private function syncAssignments(Survey $survey, array $teamIds): void
    {
        $teamIds = collect($teamIds)
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === (int) $survey->team_id)
            ->unique()
            ->values();

        $survey->assignments()->whereNotIn('team_id', $teamIds)->delete();

        foreach ($teamIds as $teamId) {
            $survey->assignments()->updateOrCreate(
                ['team_id' => $teamId],
                ['role' => 'pendukung']
            );
        }
    }

    private function authorizeView(User $user, Survey $survey): void
    {
        abort_unless($survey->isHandledBy($user), 403, 'Anda tidak memiliki akses ke kegiatan ini.');
    }

    private function authorizeUpdate(User $user, Survey $survey): void
    {
        abort_unless($survey->canBeUpdatedBy($user), 403, 'Anda hanya dapat memperbarui kegiatan tim Anda.');
    }
}
