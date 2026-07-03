<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // ── Roles ────────────────────────────────────────────────────────────
        $roles = [
            ['name' => 'System Administrator', 'slug' => 'system_admin',    'description' => 'Full access to all system features and settings.'],
            ['name' => 'Service Staff',         'slug' => 'service_staff',   'description' => 'Handles and resolves tickets assigned to their office.'],
            ['name' => 'Office Admin',        'slug' => 'office_admin',  'description' => 'Oversees office operations, staff, and service configuration.'],
            ['name' => 'Client',                'slug' => 'client',          'description' => 'Clients, alumni, and employees who submit service requests.'],
            ['name' => 'Auditor',               'slug' => 'auditor',         'description' => 'Read-only access to audit logs and report snapshots.'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                array_merge($role, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        // ── Permissions ──────────────────────────────────────────────────────
        $permissions = [
            // Ticket permissions
            ['name' => 'View Tickets',           'slug' => 'tickets.view',           'description' => 'View all tickets in the system.'],
            ['name' => 'Create Ticket',          'slug' => 'tickets.create',         'description' => 'Submit a new service ticket.'],
            ['name' => 'Update Ticket',          'slug' => 'tickets.update',         'description' => 'Edit ticket details.'],
            ['name' => 'Claim Ticket',           'slug' => 'tickets.claim',          'description' => 'Claim an unassigned ticket.'],
            ['name' => 'Transfer Ticket',        'slug' => 'tickets.transfer',       'description' => 'Transfer a ticket to another office.'],
            ['name' => 'Resolve Ticket',         'slug' => 'tickets.resolve',        'description' => 'Mark a ticket as resolved.'],
            ['name' => 'Cancel Ticket',          'slug' => 'tickets.cancel',         'description' => 'Cancel a ticket.'],
            // Office permissions
            ['name' => 'Manage Offices',         'slug' => 'offices.manage',         'description' => 'Create, update, and deactivate offices.'],
            ['name' => 'View Offices',           'slug' => 'offices.view',           'description' => 'View office listings.'],
            ['name' => 'Manage Office Staff',    'slug' => 'offices.staff.manage',   'description' => 'Add/remove staff from an office.'],
            // Service permissions
            ['name' => 'Manage Services',        'slug' => 'services.manage',        'description' => 'Create and update services offered by offices.'],
            ['name' => 'View Services',          'slug' => 'services.view',          'description' => 'View available services.'],
            // User permissions
            ['name' => 'Manage Users',           'slug' => 'users.manage',           'description' => 'Create, update, suspend, and disable user accounts.'],
            ['name' => 'View Users',             'slug' => 'users.view',             'description' => 'View user profiles.'],
            // Report permissions
            ['name' => 'View Reports',           'slug' => 'reports.view',           'description' => 'View analytic reports and snapshots.'],
            ['name' => 'Export Reports',         'slug' => 'reports.export',         'description' => 'Export report data.'],
            // Evaluation permissions
            ['name' => 'Manage Evaluations',     'slug' => 'evaluations.manage',     'description' => 'Create and manage evaluation templates.'],
            ['name' => 'Submit Evaluation',      'slug' => 'evaluations.submit',     'description' => 'Submit a satisfaction evaluation for a resolved ticket.'],
            // Audit permissions
            ['name' => 'View Audit Logs',        'slug' => 'audit.view',             'description' => 'Read-only access to the audit log.'],
            // System permissions
            ['name' => 'Manage Roles',           'slug' => 'roles.manage',           'description' => 'Assign and manage user roles and permissions.'],
            ['name' => 'Manage System Settings', 'slug' => 'system.manage',          'description' => 'Manage global system configurations and settings.'],
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $permission['slug']],
                array_merge($permission, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        // ── Role → Permission mapping ────────────────────────────────────────
        $roleMap       = DB::table('roles')->pluck('id', 'slug');
        $permissionMap = DB::table('permissions')->pluck('id', 'slug');

        $rolePermissions = [
            // System Admin — everything
            'system_admin' => array_keys($permissionMap->toArray()),

            // Office Admin
            'office_admin' => [
                'tickets.view', 'tickets.update', 'tickets.claim', 'tickets.transfer',
                'tickets.resolve', 'tickets.cancel',
                'offices.view', 'offices.staff.manage',
                'services.manage', 'services.view',
                'users.view',
                'reports.view', 'reports.export',
                'evaluations.manage',
            ],

            // Service Staff
            'service_staff' => [
                'tickets.view', 'tickets.claim',
                'tickets.resolve', 'tickets.cancel',
                'offices.view',
                'services.view',
            ],

            // Client
            'client' => [
                'tickets.create', 'tickets.cancel',
                'services.view',
                'offices.view',
                'evaluations.submit',
            ],

            // Auditor
            'auditor' => [
                'audit.view', 'reports.view',
                'tickets.view', 'users.view', 'offices.view', 'services.view',
            ],
        ];

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            $roleId = $roleMap[$roleSlug];
            foreach ($permSlugs as $permSlug) {
                if (isset($permissionMap[$permSlug])) {
                    DB::table('role_permission')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $permissionMap[$permSlug]],
                        ['role_id' => $roleId, 'permission_id' => $permissionMap[$permSlug]],
                    );
                }
            }
        }
    }
}
