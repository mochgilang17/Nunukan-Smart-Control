<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Services\SurveyProgressService;
use Illuminate\Http\Request;

class RealizationController extends Controller
{
    public function store(Request $request, Survey $survey, SurveyProgressService $service)
    {
        abort_unless($survey->canBeUpdatedBy($request->user()), 403, 'Anda tidak memiliki akses untuk memperbarui kegiatan ini.');

        $data = $request->validate([
            'value' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'realization_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'value.required' => 'Jumlah realisasi wajib diisi.',
            'value.min' => 'Jumlah realisasi harus lebih dari nol.',
            'realization_date.before_or_equal' => 'Tanggal realisasi tidak boleh melebihi hari ini.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $realization = $service->record(
            $survey,
            (float) $data['value'],
            $data['realization_date'],
            $request->user(),
            $data['notes'] ?? null
        );

        return redirect()->route('surveys.show', $survey)
            ->with('success', 'Realisasi sebesar '.number_id($realization->value, 2).' '.$survey->unit.' berhasil dicatat. Total realisasi saat ini '.number_id($realization->new_total, 2).' '.$survey->unit.'.');
    }
}
