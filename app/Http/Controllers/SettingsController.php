<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PerformanceIndicator;
use App\Models\QualityAssessment;
use App\Models\Survey;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $period = (int) $request->input('period', now()->year);
        $periods = Survey::periodOptions();
        $indicators = PerformanceIndicator::query()->orderBy('id')->get();
        $teams = Team::query()->with('leader')->orderBy('name')->get();
        $assessments = QualityAssessment::query()
            ->where('period', $period)
            ->with('assessor')
            ->get()
            ->keyBy('team_id');

        $stats = [
            'surveys' => Survey::count(),
            'teams' => Team::count(),
            'users' => User::count(),
            'logs' => ActivityLog::count(),
        ];

        $tab = $request->input('tab', 'profil');
        $allowedTabs = ['profil', 'keamanan', 'bobot', 'penilaian', 'import', 'sistem'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'profil';
        }

        if (! $request->user()->isSuperAdmin() && in_array($tab, ['bobot', 'penilaian', 'import', 'sistem'], true)) {
            $tab = 'profil';
        }

        return view('settings.index', compact('period', 'periods', 'indicators', 'teams', 'assessments', 'stats', 'tab'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
        ]);

        $user->update($data);

        ActivityLogger::log('profile.updated', 'Memperbarui profil pengguna.', $user);

        return redirect()->route('settings.index', ['tab' => 'profil'])->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        ActivityLogger::log('profile.password_changed', 'Mengubah kata sandi akun.', $request->user());

        return redirect()->route('settings.index', ['tab' => 'keamanan'])->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function updateWeights(Request $request)
    {
        $data = $request->validate([
            'weights' => ['required', 'array'],
            'weights.target' => ['required', 'numeric', 'min:0', 'max:100'],
            'weights.time' => ['required', 'numeric', 'min:0', 'max:100'],
            'weights.quality' => ['required', 'numeric', 'min:0', 'max:100'],
            'weights.reporting' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $total = array_sum(array_map('floatval', $data['weights']));

        if (abs($total - 100) > 0.01) {
            return redirect()->back()
                ->withErrors(['weights' => 'Total bobot harus tepat 100%. Nilai saat ini '.number_format($total, 2, ',', '.').'%.'])
                ->withInput();
        }

        foreach ($data['weights'] as $code => $weight) {
            PerformanceIndicator::where('code', $code)->update(['weight' => ((float) $weight) / 100]);
        }

        ActivityLogger::log('settings.weights_updated', 'Memperbarui bobot Smart Performance Score.', null, $data['weights']);

        return redirect()->route('settings.index', ['tab' => 'bobot'])->with('success', 'Bobot penilaian berhasil diperbarui.');
    }
}
