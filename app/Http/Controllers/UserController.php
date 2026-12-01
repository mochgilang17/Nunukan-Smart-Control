<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $users = User::query()
            ->with('team')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('username', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%');
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => User::ROLES,
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'user' => new User(['role' => User::ROLE_OPERATOR, 'is_active' => true]),
            'roles' => User::ROLES,
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'team_id' => ['nullable', 'exists:teams,id'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $user = User::create($data);
        $this->syncTeamMembership($user);

        ActivityLogger::log('user.created', 'Menambahkan pengguna '.$user->name.' dengan peran '.$user->roleLabel().'.', $user);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => User::ROLES,
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'team_id' => ['nullable', 'exists:teams,id'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        if ($user->id === $request->user()->id) {
            $data['role'] = User::ROLE_SUPER_ADMIN;
            $data['is_active'] = true;
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $this->syncTeamMembership($user);

        ActivityLogger::log('user.updated', 'Memperbarui data pengguna '.$user->name.'.', $user);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        ActivityLogger::log(
            'user.status_changed',
            ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' akun '.$user->name.'.',
            $user
        );

        return redirect()->back()->with('success', 'Status akun '.$user->name.' berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update(['password' => $data['password']]);

        ActivityLogger::log('user.password_reset', 'Mereset kata sandi pengguna '.$user->name.'.', $user);

        return redirect()->back()->with('success', 'Kata sandi '.$user->name.' berhasil direset. Sampaikan kata sandi baru kepada pengguna melalui kanal yang aman.');
    }

    private function syncTeamMembership(User $user): void
    {
        $user->teams()->detach();

        if (! $user->team_id) {
            return;
        }

        $team = Team::find($user->team_id);
        $role = $team && $team->leader_id === $user->id ? 'Ketua Tim' : 'Anggota';

        $user->teams()->attach($user->team_id, [
            'role_in_team' => $role,
            'joined_at' => now()->toDateString(),
        ]);
    }
}
