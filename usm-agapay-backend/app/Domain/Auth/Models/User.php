<?php

namespace App\Domain\Auth\Models;

use App\Domain\Auth\Observers\UserObserver;
use App\Domain\Flag\Models\FlagStatus;
use App\Domain\Office\Models\Office;
use App\Domain\Ticket\Models\TicketAssignment;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $guard_name = 'web';

    public const ROLE_CLIENT = 'client';

    public const ROLE_OFFICE_ADMIN = 'office_admin';

    /**
     * The attributes that are mass-assignable.
     * Covers both OAuth-created and admin-managed fields.
     */
    protected $fillable = [
        'google_id',
        'name',
        'email',
        'email_verified_at',

        'password',
        'role',
        'status',
        'is_system_admin',
        'phone',
        'college_program',
        'avatar_path',
        'google_avatar_url',
        'tickets_last_viewed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_system_admin' => 'boolean',
            'tickets_last_viewed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    protected static function booted(): void
    {
        static::observe(UserObserver::class);
    }

    // ── Relationships ─────────────────────────────────────────────

    /**
     * The offices this user is assigned to as staff (via office_staff pivot).
     */
    public function offices(): BelongsToMany
    {
        return $this->belongsToMany(
            Office::class,
            'office_staff',
            'user_id',
            'office_id',
        )->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'staff_id');
    }

    public function flagStatus(): MorphMany
    {
        return $this->morphMany(FlagStatus::class, 'flaggable');
    }

    // ── Status helpers ────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isWarning(): bool
    {
        return $this->status === 'warning';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isDisabled(): bool
    {
        return $this->status === 'disabled';
    }

    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    /**
     * Single centralized check for the system_admin role. All in-scope
     * authorization code asks this helper instead of inspecting the role
     * directly, so the 'system_admin' role name lives in one place.
     */
    public function isSystemAdmin(): bool
    {
        return $this->hasRole('system_admin');
    }

    public function canManageOffice(Office|int|string $office): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        if (! $this->can('tickets.assign')) {
            return false;
        }

        $officeId = $office instanceof Office ? $office->getKey() : $office;

        return $this->offices()
            ->whereKey($officeId)
            ->exists();
    }

}
