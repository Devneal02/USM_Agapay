<?php

namespace App\Domain\Auth\Models;

use App\Domain\Office\Models\Office;
use App\Domain\Office\Models\OfficeStaff;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_CLIENT = 'client';

    public const ROLE_SERVICE_STAFF = 'service_staff';

    public const ROLE_OFFICE_ADMIN = 'office_admin';

    public const ROLE_SYSTEM_ADMIN = 'system_admin';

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
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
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

    /**
     * Convenience accessor — primary office for staff users.
     * Returns the first assigned office or null for clients.
     */
    public function primaryOffice(): HasOne
    {
        return $this->hasOne(
            OfficeStaff::class,
            'user_id',
        );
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

    public function isServiceStaff(): bool
    {
        return $this->role === self::ROLE_SERVICE_STAFF;
    }

    public function isOfficeAdmin(): bool
    {
        return $this->role === self::ROLE_OFFICE_ADMIN;
    }

    public function isSystemAdmin(): bool
    {
        return $this->role === self::ROLE_SYSTEM_ADMIN;
    }

    public function canManageOffice(Office|int|string $office): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        if (! $this->isOfficeAdmin()) {
            return false;
        }

        $officeId = $office instanceof Office ? $office->getKey() : $office;

        return $this->offices()
            ->whereKey($officeId)
            ->exists();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id'
        );
    }

    public function hasPermissionTo(string $permissionSlug): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permissionSlug) {
                $query->where('slug', $permissionSlug);
            })->exists();
    }
}
