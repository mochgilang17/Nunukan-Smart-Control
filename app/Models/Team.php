<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'leader_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'team_members')
            ->withPivot(['role_in_team', 'joined_at'])
            ->withTimestamps();
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class);
    }

    public function assignments()
    {
        return $this->hasMany(SurveyAssignment::class);
    }

    public function qualityAssessments()
    {
        return $this->hasMany(QualityAssessment::class);
    }

    public function performanceScores()
    {
        return $this->hasMany(PerformanceScore::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function assessmentFor(int $period): ?QualityAssessment
    {
        if ($this->relationLoaded('qualityAssessments')) {
            return $this->qualityAssessments->firstWhere('period', $period);
        }

        return $this->qualityAssessments()->where('period', $period)->first();
    }
}
