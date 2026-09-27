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
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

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
        'consent_prompted',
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
            'consent_prompted' => 'boolean',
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
     * Fully-resolved avatar URL for display anywhere in the system.
     *
     * Uploaded avatars live on the public disk so the returned URL is a
     * publicly serveable same-origin path (e.g. http://host/storage/...).
     * Falls back to the Google account photo when no avatar was uploaded.
     */
    public function avatarUrl(): ?string
    {
        if ($this->avatar_path) {
            return Storage::disk('public')->url($this->avatar_path);
        }

        return $this->google_avatar_url;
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

    /**
     * Whether the user may manage an office's office-scoped functions.
     *
     * Access is decided purely by the permissions granted on the roles &
     * permissions page; office membership/assignment is a data-scoping field,
     * not an access grant. System admins are always allowed.
     */
    public function canManageOffice(Office|int|string $office): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        return $this->hasAnyOfficePermission();
    }

    /**
     * Office-wide permissions granted via the roles & permissions page.
     * Holding any of these grants access to office-scoped management functions.
     */
    private function hasAnyOfficePermission(): bool
    {
        $permissions = [
            'offices.view',
            'offices.create',
            'offices.edit',
            'offices.delete',
            'offices.schedule.view',
            'offices.schedule.edit',
            'office.staff.view',
            'office.staff.add',
            'office.staff.remove',
            'office.services.view',
            'office.services.create',
            'office.services.edit',
            'office.services.delete',
            'evaluations.view',
            'evaluations.template.create',
            'evaluations.template.edit',
            'evaluations.template.delete',
            'evaluations.template.assign',
        ];

        foreach ($permissions as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }

        return false;
    }

}
