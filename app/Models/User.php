<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'preferred_study_site'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const string AdministratorRole = 'admin';

    public const string ResearcherRole = 'researcher';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => self::ResearcherRole,
        'is_active' => true,
    ];

    public function isAdministrator(): bool
    {
        return $this->is_active && $this->role === self::AdministratorRole;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get videos uploaded by the user.
     */
    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    /**
     * Get monitoring sessions created by the user.
     */
    public function monitoringSessions(): HasMany
    {
        return $this->hasMany(MonitoringSession::class);
    }
}
