<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_KEPALA = 'kepala';

    public const ROLE_KETUA_TIM = 'ketua_tim';

    public const ROLE_OPERATOR = 'operator';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_KEPALA => 'Kepala BPS',
        self::ROLE_KETUA_TIM => 'Ketua Tim',
        self::ROLE_OPERATOR => 'Operator',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'team_id',
        'jabatan',
        'phone',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function ledTeams()
    {
        return $this->hasMany(Team::class, 'leader_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot(['role_in_team', 'joined_at'])
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isKepala(): bool
    {
        return $this->role === self::ROLE_KEPALA;
    }

    public function isKetuaTim(): bool
    {
        return $this->role === self::ROLE_KETUA_TIM;
    }

    public function isOperator(): bool
    {
        return $this->role === self::ROLE_OPERATOR;
    }

    public function isExecutive(): bool
    {
        return $this->isSuperAdmin() || $this->isKepala();
    }

    public function canManageOperational(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canUpdateRealization(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_KETUA_TIM, self::ROLE_OPERATOR], true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? Str::headline($this->role);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        if (count($parts) >= 2) {
            return Str::upper(Str::substr($parts[0], 0, 1).Str::substr($parts[1], 0, 1));
        }

        return Str::upper(Str::substr($this->name, 0, 2));
    }
}
