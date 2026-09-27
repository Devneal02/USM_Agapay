<?php

namespace App\Domain\Auth\Support;

use Spatie\Permission\Models\Permission;

/**
 * RoleDefaultPermissions
 *
 * Single source of truth for the default permission sets granted to the
 * built-in roles (client, service_staff, office_admin, system_admin).
 *
 * Shared by RolePermissionSeeder (which seeds fresh databases) and the
 * role "restore defaults" flow (RoleController::restoreDefaults) so that
 * restoring a role in the UI always reproduces exactly the seeded set.
 *
 * The system-admin set is computed dynamically — every permission except
 * the office tooling (schedule, services, staff) and ticket submission
 * (tickets.create), because system admin is limited to oversight. tickets.view
 * is granted so system admins can browse all tickets across the system
 * (scope = all tickets via visibleTicketsQuery).
 */
final class RoleDefaultPermissions
{
    /**
     * Permissions never granted to the system_admin role by default. These
     * may be granted ad hoc when a system admin also operates an office.
     *
     * @var array<string>
     */
    private const SYSTEM_ADMIN_EXCLUDED = [
        'tickets.create',
        'offices.schedule.view',
        'offices.schedule.edit',
        'office.staff.view',
        'office.staff.add',
        'office.staff.remove',
        'office.services.view',
        'office.services.create',
        'office.services.edit',
        'office.services.delete',
        'services.available',
    ];
    /**
     * Static default permission slugs for every built-in role except
     * system_admin, which is resolved dynamically by {@see for()}.
     *
     * @var array<string, array<string>>
     */
    private const DEFAULTS = [
        'client' => [
            'tickets.view',
            'tickets.details',
            'tickets.create',
            'tickets.comment',
            'tickets.add.attachments',
            'tickets.cancel',
            'tickets.evaluate',
            'evaluations.submit',
            'faq.view',
            'dashboard.view',
            'profile.view',
            'profile.edit',
            'notifications.view',
            'settings.view',
            'about.view',
            'services.available',
            'legal.public.view',
            'consent.view',
            'consent.accept',
        ],
        'service_staff' => [
            'tickets.view',
            'tickets.details',
            'tickets.comment',
            'tickets.add.attachments',
            'faq.view',
            'dashboard.view',
            'profile.view',
            'profile.edit',
            'notifications.view',
            'about.view',
            'tickets.resolve',
            'tickets.cancel',
            'reports.view',
            'settings.view',
            'services.available',
            'consent.view',
            'consent.accept',
        ],
        'office_admin' => [
            'tickets.view',
            'tickets.details',
            'tickets.comment',
            'tickets.add.attachments',
            'faq.view',
            'dashboard.view',
            'profile.view',
            'profile.edit',
            'notifications.view',
            'about.view',
            'tickets.open',
            'tickets.transfer',
            'tickets.assign',
            'tickets.cancel',
            'reports.view',
            'reports.export',
            'arta.view',
            'settings.view',
            'offices.schedule.view',
            'offices.schedule.edit',
            'office.staff.view',
            'office.staff.add',
            'office.staff.remove',
            'office.services.view',
            'office.services.create',
            'office.services.edit',
            'office.services.delete',
            'services.available',
            'consent.view',
            'consent.accept',
        ],
    ];

    /**
     * Default permission slugs for the given built-in role.
     *
     * @return array<string>
     */
    public static function for(string $roleSlug): array
    {
        if ($roleSlug === 'system_admin') {
            return Permission::query()->pluck('name')->reject(
                fn (string $name) => in_array($name, self::SYSTEM_ADMIN_EXCLUDED, true),
            )->values()->all();
        }

        return self::DEFAULTS[$roleSlug] ?? [];
    }

    /**
     * Slugs of every built-in role that ships with static defaults.
     *
     * @return array<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::DEFAULTS);
    }
}