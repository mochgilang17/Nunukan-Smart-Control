<?php

namespace App\Http\Controllers;

use App\Models\QualityAssessment;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class QualityAssessmentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'team_id' => ['required', 'exists:teams,id'],
            'period' => ['required', 'integer', 'min:2020', 'max:2100'],
            'quality_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'reporting_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'quality_score.max' => 'Nilai kualitas maksimal 100.',
            'reporting_score.max' => 'Nilai kedisiplinan pelaporan maksimal 100.',
        ]);

        $assessment = QualityAssessment::updateOrCreate(
            ['team_id' => $data['team_id'], 'period' => $data['period']],
            [
                'quality_score' => $data['quality_score'],
                'reporting_score' => $data['reporting_score'],
                'assessor_id' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
                'assessed_at' => now(),
            ]
        );

        ActivityLogger::log(
            'assessment.saved',
            'Menyimpan penilaian kualitas dan pelaporan tim periode '.$data['period'].'.',
            $assessment,
            ['quality' => (float) $data['quality_score'], 'reporting' => (float) $data['reporting_score']]
        );

        return redirect()->back()->with('success', 'Penilaian kinerja tim berhasil disimpan.');
    }
}
