<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Survey extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PLANNED = 'planned';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PLANNED => 'Direncanakan',
        self::STATUS_RUNNING => 'Berjalan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const CATEGORIES = [
        'survei' => 'Survei',
        'sensus' => 'Sensus',
        'pemutakhiran' => 'Pemutakhiran',
        'pendataan' => 'Pendataan',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'code',
        'name',
        'description',
        'team_id',
        'leader_id',
        'target',
        'realisasi',
        'unit',
        'indicator',
        'start_date',
        'deadline',
        'completed_at',
        'status',
        'category',
        'period',
        'progress_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target' => 'float',
            'realisasi' => 'float',
            'start_date' => 'date',
            'deadline' => 'date',
            'completed_at' => 'date',
            'period' => 'integer',
        ];
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments()
    {
        return $this->hasMany(SurveyAssignment::class);
    }

    public function assignedTeams()
    {
        return $this->belongsToMany(Team::class, 'survey_assignments')
            ->withPivot(['role', 'notes'])
            ->withTimestamps();
    }

    public function realizations()
    {
        return $this->hasMany(Realization::class)->latest('realization_date')->latest('id');
    }

    public function qualityAssessments()
    {
        return $this->hasMany(QualityAssessment::class);
    }

    public function getProgressPercentAttribute(): float
    {
        if ($this->target <= 0) {
            return 0;
        }

        return round(min(100, ($this->realisasi / $this->target) * 100), 2);
    }

    public function getRawProgressPercentAttribute(): float
    {
        if ($this->target <= 0) {
            return 0;
        }

        return round(($this->realisasi / $this->target) * 100, 2);
    }

    public function getRemainingTargetAttribute(): float
    {
        return max(0, round($this->target - $this->realisasi, 2));
    }

    /**
     * Status yang ditampilkan, memperhitungkan deadline dan capaian.
     */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 'cancelled';
        }

        if ($this->status === self::STATUS_COMPLETED) {
            return 'completed';
        }

        if ($this->deadline && $this->deadline->isPast() && $this->realisasi < $this->target) {
            return 'late';
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return 'planned';
        }

        return 'running';
    }

    public function getDisplayStatusLabelAttribute(): string
    {
        return match ($this->display_status) {
            'completed' => 'Selesai',
            'late' => 'Terlambat',
            'running' => 'Berjalan',
            'cancelled' => 'Dibatalkan',
            default => 'Direncanakan',
        };
    }

    public function getDaysRemainingAttribute(): ?int
    {
        if (! $this->deadline) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->deadline->startOfDay(), false);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->deadline
            && $this->deadline->isPast()
            && ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    /**
     * Progres yang seharusnya dicapai berdasarkan jadwal linier.
     */
    public function getExpectedPercentAttribute(): ?float
    {
        if (! $this->start_date || ! $this->deadline || $this->target <= 0) {
            return null;
        }

        if (now()->startOfDay()->lt($this->start_date)) {
            return 0;
        }

        $totalDays = max(1, $this->start_date->diffInDays($this->deadline));
        $elapsed = min($totalDays, max(0, $this->start_date->diffInDays(now()->startOfDay())));

        return round(($elapsed / $totalDays) * 100, 2);
    }

    public function getIsBehindScheduleAttribute(): bool
    {
        $expected = $this->expected_percent;

        if ($expected === null || $this->status === self::STATUS_COMPLETED) {
            return false;
        }

        return $this->progress_percent + 10 < $expected;
    }

    public function scopeForUser(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->isSuperAdmin() || $user->isKepala()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('team_id', $user->team_id)
                ->orWhereHas('assignments', fn (Builder $assignment) => $assignment->where('team_id', $user->team_id));
        });
    }

    public function isHandledBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isExecutive()) {
            return true;
        }

        return $this->team_id === $user->team_id
            || $this->assignments()->where('team_id', $user->team_id)->exists();
    }

    public function canBeUpdatedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return in_array($user->role, [User::ROLE_KETUA_TIM, User::ROLE_OPERATOR], true) && $this->isHandledBy($user);
    }

    public function scopeFilterStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'completed' => $query->where('status', self::STATUS_COMPLETED),
            'cancelled' => $query->where('status', self::STATUS_CANCELLED),
            'late' => $query->whereIn('status', [self::STATUS_PLANNED, self::STATUS_RUNNING])
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->whereColumn('realisasi', '<', 'target'),
            'running' => $query->whereIn('status', [self::STATUS_PLANNED, self::STATUS_RUNNING])
                ->where(function (Builder $q) {
                    $q->whereNull('start_date')->orWhereDate('start_date', '<=', now()->toDateString());
                })
                ->where(function (Builder $q) {
                    $q->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
                })
                ->whereColumn('realisasi', '<', 'target'),
            'planned' => $query->where('status', self::STATUS_PLANNED)
                ->where(function (Builder $q) {
                    $q->whereNull('start_date')->orWhereDate('start_date', '>', now()->toDateString());
                }),
            default => $query,
        };
    }

    public function scopeForPeriod(Builder $query, ?int $period): Builder
    {
        return $period ? $query->where('period', $period) : $query;
    }

    public function scopeForCategory(Builder $query, ?string $category): Builder
    {
        return $category && $category !== 'all' ? $query->where('category', $category) : $query;
    }

    public function completionDate(): ?Carbon
    {
        return $this->completed_at;
    }

    public static function periodOptions(): Collection
    {
        return static::query()
            ->select('period')
            ->distinct()
            ->orderByDesc('period')
            ->pluck('period');
    }
}
