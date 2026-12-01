<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SpsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index(Request $request, SpsService $sps)
    {
        $period = (int) $request->input('period', now()->year);
        $periods = Survey::periodOptions();

        $teams = Team::query()
            ->with('leader')
            ->withCount(['members', 'surveys as period_surveys_count' => fn ($query) => $query->where('period', $period)])
            ->withSum(['surveys as period_target' => fn ($query) => $query->where('period', $period)], 'target')
            ->withSum(['surveys as period_realisasi' => fn ($query) => $query->where('period', $period)], 'realisasi')
            ->orderBy('name')
            ->get();

        $scores = collect($sps->calculateAll($period))->keyBy('team_id');

        return view('teams.index', compact('teams', 'scores', 'period', 'periods'));
    }

    public function create()
    {
        $leaders = User::query()
            ->where('role', User::ROLE_KETUA_TIM)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('teams.create', compact('leaders'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['code'] = strtoupper($data['code']);

        $team = Team::create($data);

        if ($team->leader_id) {
            $leader = User::find($team->leader_id);
            $team->members()->syncWithoutDetaching([$leader->id => ['role_in_team' => 'Ketua Tim', 'joined_at' => now()->toDateString()]]);
            if (! $leader->team_id) {
                $leader->update(['team_id' => $team->id]);
            }
        }

        ActivityLogger::log('team.created', 'Menambahkan tim '.$team->name.'.', $team);

        return redirect()->route('teams.show', $team)->with('success', 'Tim berhasil ditambahkan.');
    }

    public function show(Request $request, Team $team, SpsService $sps)
    {
        $period = (int) $request->input('period', now()->year);
        $periods = Survey::periodOptions();

        $team->load(['leader', 'members', 'qualityAssessments' => fn ($query) => $query->orderByDesc('period')]);

        $surveys = $team->surveys()
            ->with('leader')
            ->where('period', $period)
            ->orderBy('deadline')
            ->paginate(10)
            ->withQueryString();

        $result = $sps->calculateTeam($team, $period);
        $assessment = $team->qualityAssessments->firstWhere('period', $period);
        $availableUsers = User::query()
            ->whereIn('role', [User::ROLE_KETUA_TIM, User::ROLE_OPERATOR])
            ->where('is_active', true)
            ->whereNotIn('id', $team->members->pluck('id'))
            ->orderBy('name')
            ->get();

        return view('teams.show', compact('team', 'surveys', 'period', 'periods', 'result', 'assessment', 'availableUsers'));
    }

    public function edit(Team $team)
    {
        $leaders = User::query()
            ->whereIn('role', [User::ROLE_KETUA_TIM, User::ROLE_SUPER_ADMIN])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('teams.edit', compact('team', 'leaders'));
    }

    public function update(Request $request, Team $team)
    {
        $data = $this->validatedData($request, $team);
        $previousLeader = $team->leader_id;
        $data['code'] = strtoupper($data['code']);

        $team->update($data);

        if ($team->leader_id && $team->leader_id !== $previousLeader) {
            $leader = User::find($team->leader_id);
            $team->members()->syncWithoutDetaching([$leader->id => ['role_in_team' => 'Ketua Tim', 'joined_at' => now()->toDateString()]]);
            if (! $leader->team_id) {
                $leader->update(['team_id' => $team->id]);
            }
        }

        ActivityLogger::log('team.updated', 'Memperbarui data tim '.$team->name.'.', $team);

        return redirect()->route('teams.show', $team)->with('success', 'Data tim berhasil diperbarui.');
    }

    public function destroy(Request $request, Team $team)
    {
        if ($team->surveys()->exists()) {
            return redirect()->back()->with('error', 'Tim masih memiliki kegiatan survei. Nonaktifkan tim atau pindahkan kegiatan terlebih dahulu.');
        }

        $name = $team->name;
        $team->members()->detach();
        $team->delete();

        ActivityLogger::log('team.deleted', 'Menghapus tim '.$name.'.');

        return redirect()->route('teams.index')->with('success', 'Tim berhasil dihapus.');
    }

    public function addMember(Request $request, Team $team)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $user = User::findOrFail($data['user_id']);

        $team->members()->syncWithoutDetaching([
            $user->id => ['role_in_team' => 'Anggota', 'joined_at' => now()->toDateString()],
        ]);

        if (! $user->team_id) {
            $user->update(['team_id' => $team->id]);
        }

        ActivityLogger::log('team.member_added', 'Menambahkan '.$user->name.' ke tim '.$team->name.'.', $team, ['user_id' => $user->id]);

        return redirect()->back()->with('success', 'Anggota tim berhasil ditambahkan.');
    }

    public function removeMember(Request $request, Team $team, User $user)
    {
        if ($team->leader_id === $user->id) {
            return redirect()->back()->with('error', 'Ketua tim tidak dapat dikeluarkan. Ubah ketua tim terlebih dahulu.');
        }

        $team->members()->detach($user->id);

        if ($user->team_id === $team->id) {
            $user->update(['team_id' => null]);
        }

        ActivityLogger::log('team.member_removed', 'Mengeluarkan '.$user->name.' dari tim '.$team->name.'.', $team, ['user_id' => $user->id]);

        return redirect()->back()->with('success', 'Anggota berhasil dikeluarkan dari tim.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Team $team = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('teams', 'code')->ignore($team?->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'leader_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode tim sudah digunakan.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
