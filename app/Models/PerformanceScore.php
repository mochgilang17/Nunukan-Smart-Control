<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'period',
        'category',
        'target_score',
        'time_score',
        'quality_score',
        'reporting_score',
        'sps',
        'performance_status',
        'is_eligible',
        'components_used',
        'details',
        'calculated_by',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'target_score' => 'float',
            'time_score' => 'float',
            'quality_score' => 'float',
            'reporting_score' => 'float',
            'sps' => 'float',
            'is_eligible' => 'boolean',
            'components_used' => 'array',
            'details' => 'array',
            'period' => 'integer',
            'calculated_at' => 'datetime',
        ];
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function calculator()
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }
}
