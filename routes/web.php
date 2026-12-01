<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\OneDashboardController;
use App\Http\Controllers\QualityAssessmentController;
use App\Http\Controllers\RealizationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/one-dashboard', [OneDashboardController::class, 'index'])->name('one-dashboard.index');
    Route::get('/pembagian-tugas', [OneDashboardController::class, 'assignments'])->name('assignments.index');

    // Monitoring survei
    Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
        Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
        Route::get('/surveys/{survey}/edit', [SurveyController::class, 'edit'])->name('surveys.edit');
        Route::put('/surveys/{survey}', [SurveyController::class, 'update'])->name('surveys.update');
        Route::delete('/surveys/{survey}', [SurveyController::class, 'destroy'])->name('surveys.destroy');
    });
    Route::get('/surveys/{survey}', [SurveyController::class, 'show'])->name('surveys.show');
    Route::patch('/surveys/{survey}/catatan', [SurveyController::class, 'updateNotes'])
        ->middleware('role:super_admin,ketua_tim,operator')->name('surveys.notes');
    Route::post('/surveys/{survey}/realisasi', [RealizationController::class, 'store'])
        ->middleware('role:super_admin,ketua_tim,operator')->name('surveys.realization');
    Route::post('/surveys/{survey}/selesai', [SurveyController::class, 'markCompleted'])
        ->middleware('role:super_admin,ketua_tim')->name('surveys.complete');
    Route::post('/surveys/{survey}/buka-kembali', [SurveyController::class, 'reopen'])
        ->middleware('role:super_admin')->name('surveys.reopen');

    // Tim
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/teams/create', [TeamController::class, 'create'])->name('teams.create');
        Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
        Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
        Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
        Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
        Route::post('/teams/{team}/anggota', [TeamController::class, 'addMember'])->name('teams.members.add');
        Route::delete('/teams/{team}/anggota/{user}', [TeamController::class, 'removeMember'])->name('teams.members.remove');
    });
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');

    // Leaderboard
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
    Route::post('/leaderboard/hitung-ulang', [LeaderboardController::class, 'refresh'])
        ->middleware('role:super_admin')->name('leaderboard.refresh');

    // Laporan dan ekspor
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

    // Manajemen pengguna dan administrasi
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/status', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        Route::post('/assessments', [QualityAssessmentController::class, 'store'])->name('assessments.store');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');

        Route::get('/settings/import/template', [ImportController::class, 'template'])->name('import.template');
        Route::post('/settings/import', [ImportController::class, 'store'])->name('import.store');
    });

    // Pengaturan (profil semua pengguna, konfigurasi khusus admin)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::put('/settings/bobot', [SettingsController::class, 'updateWeights'])
        ->middleware('role:super_admin')->name('settings.weights');
});
