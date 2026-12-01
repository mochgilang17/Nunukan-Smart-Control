<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id',
        'team_id',
        'role',
        'notes',
    ];

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }
}
