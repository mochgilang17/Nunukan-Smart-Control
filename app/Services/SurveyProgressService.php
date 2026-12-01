<?php

namespace App\Services;

use App\Models\Realization;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SurveyProgressService
{
    public function record(Survey $survey, float $value, string $date, ?User $user = null, ?string $notes = null): Realization
    {
        return DB::transaction(function () use ($survey, $value, $date, $user, $notes) {
            $survey->refresh();
            $previous = (float) $survey->realisasi;
            $newTotal = round($previous + $value, 2);

            $realization = Realization::create([
                'survey_id' => $survey->id,
                'team_id' => $survey->team_id,
                'user_id' => $user?->id,
                'value' => $value,
                'previous_total' => $previous,
                'new_total' => $newTotal,
                'realization_date' => $date,
                'notes' => $notes,
            ]);

            $attributes = ['realisasi' => $newTotal];

            if ($survey->target > 0 && $newTotal >= $survey->target && $survey->status !== Survey::STATUS_CANCELLED) {
                $attributes['status'] = Survey::STATUS_COMPLETED;

                if (! $survey->completed_at) {
                    $attributes['completed_at'] = $date;
                }
            }

            if ($survey->status === Survey::STATUS_PLANNED && $survey->start_date && $survey->start_date->lte(now())) {
                $attributes['status'] = $attributes['status'] ?? Survey::STATUS_RUNNING;
            }

            $survey->update($attributes);

            ActivityLogger::log(
                'realization.recorded',
                'Menambahkan realisasi '.$this->formatNumber($value).' '.$survey->unit.' pada '.$survey->name.'.',
                $survey,
                ['value' => $value, 'previous_total' => $previous, 'new_total' => $newTotal, 'date' => $date]
            );

            return $realization;
        });
    }

    public function markCompleted(Survey $survey, ?User $user = null): void
    {
        $survey->update([
            'status' => Survey::STATUS_COMPLETED,
            'completed_at' => $survey->completed_at ?: now()->toDateString(),
        ]);

        ActivityLogger::log('survey.completed', 'Menandai kegiatan '.$survey->name.' sebagai selesai.', $survey);
    }

    public function reopen(Survey $survey): void
    {
        $survey->update([
            'status' => Survey::STATUS_RUNNING,
            'completed_at' => null,
        ]);

        ActivityLogger::log('survey.reopened', 'Membuka kembali kegiatan '.$survey->name.'.', $survey);
    }

    /**
     * Sinkronisasi status ketika target / realisasi diubah manual oleh admin.
     */
    public function syncStatus(Survey $survey, bool $explicitStatus = false): void
    {
        if ($survey->status === Survey::STATUS_CANCELLED) {
            return;
        }

        if ($survey->target > 0 && $survey->realisasi >= $survey->target) {
            $survey->update([
                'status' => Survey::STATUS_COMPLETED,
                'completed_at' => $survey->completed_at ?: now()->toDateString(),
            ]);

            return;
        }

        if (! $explicitStatus) {
            $survey->update([
                'status' => Survey::STATUS_RUNNING,
                'completed_at' => null,
            ]);
        }
    }

    public function formatNumber(float $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
