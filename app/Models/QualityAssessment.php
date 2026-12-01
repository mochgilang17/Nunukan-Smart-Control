<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QualityAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'survey_id',
        'period',
        'quality_score',
        'reporting_score',
        'assessor_id',
        'notes',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'quality_score' => 'float',
            'reporting_score' => 'float',
            'period' => 'integer',
            'assessed_at' => 'datetime',
        ];
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
