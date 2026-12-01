<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KETUA_TIM = 'ketua_tim';

    public const ROLE_ANGGOTA = 'anggota';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_KETUA_TIM => 'Ketua Tim',
        self::ROLE_ANGGOTA => 'Anggota Tim',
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

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isKetuaTim(): bool
    {
        return $this->role === self::ROLE_KETUA_TIM;
    }

    public function isAnggota(): bool
    {
        return $this->role === self::ROLE_ANGGOTA;
    }

    /**
     * Admin memiliki akses penuh ke seluruh data lintas tim.
     */
    public function isExecutive(): bool
    {
        return $this->isAdmin();
    }

    public function canManageOperational(): bool
    {
        return $this->isAdmin();
    }

    public function canUpdateRealization(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_KETUA_TIM, self::ROLE_ANGGOTA], true);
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
