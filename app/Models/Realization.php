<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Realization extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id',
        'team_id',
        'user_id',
        'value',
        'previous_total',
        'new_total',
        'realization_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'previous_total' => 'float',
            'new_total' => 'float',
            'realization_date' => 'date',
        ];
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
