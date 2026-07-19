<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\PermissionDependency;
use App\Domain\Auth\Models\PermissionGroup;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            ['slug' => 'system_admin', 'name' => 'System Administrator', 'description' => 'Full access to all system features and settings.'],
            ['slug' => 'office_admin', 'name' => 'Office Admin', 'description' => 'Oversees office operations, staff, and service configuration.'],
            ['slug' => 'service_staff', 'name' => 'Service Staff', 'description' => 'Handles and resolves tickets assigned to their office.'],
            ['slug' => 'client', 'name' => 'Client', 'description' => 'Clients, alumni, and employees who submit service requests.'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['name' => $role['slug'], 'guard_name' => 'web'],
                ['display_name' => $role['name'], 'description' => $role['description']],
            );
        }

        Permission::query()->where('guard_name', 'web')->delete();

        $groups = [
            ['key' => 'tickets', 'name' => 'Tickets', 'description' => 'Ticket management and processing permissions.', 'sort_order' => 1],
            ['key' => 'offices', 'name' => 'Offices', 'description' => 'Office management permissions.', 'sort_order' => 2],
            ['key' => 'staff', 'name' => 'Staff', 'description' => 'Staff management permissions.', 'sort_order' => 3],
            ['key' => 'services', 'name' => 'Services', 'description' => 'Service catalog management permissions.', 'sort_order' => 4],
            ['key' => 'users', 'name' => 'Users', 'description' => 'User administration permissions.', 'sort_order' => 5],
            ['key' => 'reports', 'name' => 'Reports', 'description' => 'Reporting and analytics permissions.', 'sort_order' => 6],
            ['key' => 'evaluations', 'name' => 'Evaluations', 'description' => 'Evaluation template and results permissions.', 'sort_order' => 7],
            ['key' => 'faq', 'name' => 'FAQ', 'description' => 'FAQ management permissions.', 'sort_order' => 8],
            ['key' => 'system', 'name' => 'System', 'description' => 'System-level and standalone permissions.', 'sort_order' => 9],
        ];

        foreach ($groups as $group) {
            PermissionGroup::query()->updateOrCreate(
                ['key' => $group['key']],
                ['name' => $group['name'], 'description' => $group['description'], 'sort_order' => $group['sort_order']],
            );
        }

        $groupMap = PermissionGroup::query()->pluck('id', 'key');

        $permissions = [
            // ── Tickets (10) ──────────────────────────────────────────────
            ['slug' => 'tickets.view', 'name' => 'View Tickets', 'description' => 'View ticket queues and ticket details.', 'group' => 'tickets'],
            ['slug' => 'tickets.create', 'name' => 'Create Ticket', 'description' => 'Submit a new service ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.open', 'name' => 'Open Ticket', 'description' => 'Accept and open an unassigned or submitted ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.transfer', 'name' => 'Transfer Ticket', 'description' => 'Transfer a ticket to another service or office.', 'group' => 'tickets'],
            ['slug' => 'tickets.resolve', 'name' => 'Resolve Ticket', 'description' => 'Mark a ticket as resolved.', 'group' => 'tickets'],
            ['slug' => 'tickets.cancel', 'name' => 'Cancel Ticket', 'description' => 'Cancel a ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.comment', 'name' => 'Comment on Tickets', 'description' => 'Read and add ticket discussion comments.', 'group' => 'tickets'],
            ['slug' => 'tickets.add.attachments', 'name' => 'Add Ticket Attachments', 'description' => 'Upload and manage ticket attachments.', 'group' => 'tickets'],
            ['slug' => 'tickets.evaluate', 'name' => 'Evaluate Ticket', 'description' => 'Access and submit ticket evaluation forms.', 'group' => 'tickets'],
            ['slug' => 'tickets.manage.view', 'name' => 'Manage Tickets', 'description' => 'Access the ticket management page with cross-office visibility.', 'group' => 'tickets'],

            // ── Offices (5) ───────────────────────────────────────────────
            ['slug' => 'offices.view', 'name' => 'View Offices', 'description' => 'View office listings and profiles.', 'group' => 'offices'],
            ['slug' => 'offices.edit', 'name' => 'Edit Offices', 'description' => 'Create and update office details.', 'group' => 'offices'],
            ['slug' => 'offices.delete', 'name' => 'Delete Offices', 'description' => 'Deactivate or delete an office.', 'group' => 'offices'],
            ['slug' => 'offices.schedules.view', 'name' => 'View Office Schedules', 'description' => 'View office operating schedules.', 'group' => 'offices'],
            ['slug' => 'offices.schedules.edit', 'name' => 'Edit Office Schedules', 'description' => 'Configure office operating schedules.', 'group' => 'offices'],

            // ── Staff (5) ─────────────────────────────────────────────────
            ['slug' => 'staff.view', 'name' => 'View Staff', 'description' => 'View and search staff assigned to offices.', 'group' => 'staff'],
            ['slug' => 'staff.assign', 'name' => 'Assign Staff', 'description' => 'Assign staff to offices.', 'group' => 'staff'],
            ['slug' => 'staff.add', 'name' => 'Add Staff', 'description' => 'Add new staff members to offices.', 'group' => 'staff'],
            ['slug' => 'staff.remove', 'name' => 'Remove Staff', 'description' => 'Remove staff from offices.', 'group' => 'staff'],
            ['slug' => 'staff.manage.view', 'name' => 'Manage Staff', 'description' => 'Access the staff management page.', 'group' => 'staff'],

            // ── Services (5) ──────────────────────────────────────────────
            ['slug' => 'services.view', 'name' => 'View Services', 'description' => 'View available university services.', 'group' => 'services'],
            ['slug' => 'services.create', 'name' => 'Create Services', 'description' => 'Create new services offered by offices.', 'group' => 'services'],
            ['slug' => 'services.edit', 'name' => 'Edit Services', 'description' => 'Update services offered by offices.', 'group' => 'services'],
            ['slug' => 'services.delete', 'name' => 'Delete Services', 'description' => 'Delete services offered by offices.', 'group' => 'services'],
            ['slug' => 'services.manage.view', 'name' => 'Manage Services', 'description' => 'Access the service management page.', 'group' => 'services'],

            // ── Users (5) ─────────────────────────────────────────────────
            ['slug' => 'users.view', 'name' => 'View Users', 'description' => 'View user accounts and profiles.', 'group' => 'users'],
            ['slug' => 'users.edit', 'name' => 'Edit Users', 'description' => 'Update and manage user accounts.', 'group' => 'users'],
            ['slug' => 'users.create', 'name' => 'Create Users', 'description' => 'Create new user accounts.', 'group' => 'users'],
            ['slug' => 'users.delete', 'name' => 'Delete Users', 'description' => 'Delete or deactivate user accounts.', 'group' => 'users'],

            // ── Reports (2) ───────────────────────────────────────────────
            ['slug' => 'reports.view', 'name' => 'View Reports', 'description' => 'View analytics reports and performance dashboards.', 'group' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Export Reports', 'description' => 'Export report data.', 'group' => 'reports'],

            // ── Evaluations (7) ───────────────────────────────────────────
            ['slug' => 'evaluations.view', 'name' => 'View Evaluations', 'description' => 'View evaluation templates and configurations.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.create', 'name' => 'Create Evaluation Template', 'description' => 'Create new evaluation templates.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.edit', 'name' => 'Edit Evaluation Template', 'description' => 'Update evaluation templates.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.delete', 'name' => 'Delete Evaluation Template', 'description' => 'Delete or archive evaluation templates.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.assign', 'name' => 'Assign Evaluation Template', 'description' => 'Assign evaluation templates to services.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.results.view', 'name' => 'View Evaluation Results', 'description' => 'View submitted evaluation results.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.submit', 'name' => 'Submit Evaluation', 'description' => 'Submit a satisfaction evaluation for a resolved ticket.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.manage.view', 'name' => 'Manage Evaluations', 'description' => 'Access the evaluation templates management page.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.manage.results.view', 'name' => 'Manage Evaluation Results', 'description' => 'Access the evaluation results management page.', 'group' => 'evaluations'],

            // ── FAQ (4) ───────────────────────────────────────────────────
            ['slug' => 'faq.view', 'name' => 'View FAQ', 'description' => 'View FAQ listings.', 'group' => 'faq'],
            ['slug' => 'faq.create', 'name' => 'Create FAQ', 'description' => 'Create new FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.edit', 'name' => 'Edit FAQ', 'description' => 'Update existing FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.delete', 'name' => 'Delete FAQ', 'description' => 'Delete FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.manage.view', 'name' => 'Manage FAQ', 'description' => 'Access the FAQ management page.', 'group' => 'faq'],

            // ── System / Standalone (13) ────────────────────────────────
            ['slug' => 'arta.view', 'name' => 'View ARTA Metrics', 'description' => 'View ARTA compliance metrics.', 'group' => 'system'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'description' => 'Read audit log entries.', 'group' => 'system'],
            ['slug' => 'notifications.view', 'name' => 'View Notifications', 'description' => 'View system notifications.', 'group' => 'system'],
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'description' => 'Access role-specific dashboard pages.', 'group' => 'system'],
            ['slug' => 'settings.view', 'name' => 'View Settings', 'description' => 'Access personal settings.', 'group' => 'system'],
            ['slug' => 'help.view', 'name' => 'View Help', 'description' => 'Access help and support pages.', 'group' => 'system'],
            ['slug' => 'health.view', 'name' => 'View Health', 'description' => 'View system health checks.', 'group' => 'system'],
            ['slug' => 'schedules.manage.view', 'name' => 'Manage Schedules', 'description' => 'Access the schedule management page.', 'group' => 'system'],
            ['slug' => 'permissions.manage.view', 'name' => 'Manage Permissions', 'description' => 'Access the roles and permissions management page.', 'group' => 'system'],
            ['slug' => 'profile.view', 'name' => 'View Profile', 'description' => 'View own account profile.', 'group' => 'system'],
            ['slug' => 'profile.edit', 'name' => 'Edit Profile', 'description' => 'Update own profile and avatar.', 'group' => 'system'],
            ['slug' => 'permissions.edit', 'name' => 'Edit Permissions', 'description' => 'Manage roles and permission assignments.', 'group' => 'system'],
        ];

        foreach ($permissions as $permission) {
            Permission::create([
                'name' => $permission['slug'],
                'guard_name' => 'web',
                'display_name' => $permission['name'],
                'description' => $permission['description'],
                'permission_group_id' => $groupMap[$permission['group']] ?? null,
            ]);
        }

        // ── Role Permission Assignments ──────────────────────────────────
        //
        // Hierarchy (from the permission catalog):
        //   tickets.open/transfer/resolve/cancel/comment/add.attachments/evaluate → tickets.view
        //   offices.edit → offices.view;  offices.delete → offices.edit
        //   offices.schedules.edit → offices.schedules.view → offices.view
        //   staff.assign/add/remove → staff.view
        //   services.edit → services.view
        //   users.edit/create → users.view;  users.delete → users.edit
        //   reports.export → reports.view
        //   evaluations.template.create/edit/assign → evaluations.view
        //   evaluations.template.delete → evaluations.template.edit
        //   evaluations.results.view → evaluations.view
        //   faq.edit → faq.view;  faq.delete → faq.edit
        //   profile.edit → profile.view

        $rolePermissions = [
            'client' => [
                'tickets.view',
                'tickets.create',
                'tickets.comment',
                'tickets.add.attachments',
                'tickets.evaluate',
                'evaluations.submit',
                'services.view',
                'faq.view',
                'dashboard.view',
                'profile.view',
                'profile.edit',
                'notifications.view',
                'help.view',
            ],
            'service_staff' => [
                // Everything client has
                'tickets.view',
                'tickets.create',
                'tickets.comment',
                'tickets.add.attachments',
                'tickets.evaluate',
                'evaluations.submit',
                'faq.view',
                'dashboard.view',
                'profile.view',
                'profile.edit',
                'notifications.view',
                'help.view',
                // Additional
                'tickets.open',
                'tickets.transfer',
                'tickets.resolve',
                'tickets.cancel',
                'reports.view',
                'evaluations.view',
                'evaluations.results.view',
                'arta.view',
                'settings.view',
                // Staff
                'staff.view',
            ],
            'office_admin' => [
                // Everything service_staff has
                'tickets.view',
                'tickets.create',
                'tickets.comment',
                'tickets.add.attachments',
                'tickets.evaluate',
                'evaluations.submit',
                'faq.view',
                'faq.create',
                'faq.edit',
                'dashboard.view',
                'profile.view',
                'profile.edit',
                'notifications.view',
                'help.view',
                'tickets.open',
                'tickets.transfer',
                'tickets.resolve',
                'tickets.cancel',
                'reports.view',
                'reports.export',
                'evaluations.view',
                'evaluations.results.view',
                'evaluations.template.create',
                'evaluations.template.edit',
                'evaluations.template.assign',
                'arta.view',
                'settings.view',
                'audit.view',
                // Office management
                'offices.view',
                'offices.edit',
                'offices.schedules.view',
                'offices.schedules.edit',
                // Staff management
                'staff.view',
                'staff.assign',
                'staff.add',
                'staff.remove',
                // Services
                'services.view',
                'services.create',
                'services.edit',
                'services.delete',
                // Users (view only)
                'users.view',
                // System-level management
                'permissions.manage.view',
            ],
            'system_admin' => Permission::query()->pluck('name')->all(),
        ];

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            Role::findByName($roleSlug)->syncPermissions($permSlugs);
        }

        // ── Permission Dependencies ──────────────────────────────────────
        // Maps permission slug => array of required prerequisite slugs.
        $dependencies = [
            'tickets.open' => ['tickets.view'],
            'tickets.transfer' => ['tickets.view'],
            'tickets.resolve' => ['tickets.view'],
            'tickets.cancel' => ['tickets.view'],
            'tickets.comment' => ['tickets.view'],
            'tickets.add.attachments' => ['tickets.view'],
            'tickets.evaluate' => ['tickets.view'],

            'offices.edit' => ['offices.view'],
            'offices.delete' => ['offices.edit'],
            'offices.schedules.view' => ['offices.view'],
            'offices.schedules.edit' => ['offices.schedules.view'],

            'staff.assign' => ['staff.view'],
            'staff.add' => ['staff.view'],
            'staff.remove' => ['staff.view'],

            'services.create' => ['services.view'],
            'services.edit' => ['services.view'],
            'services.delete' => ['services.edit'],

            'users.edit' => ['users.view'],
            'users.create' => ['users.view'],
            'users.delete' => ['users.edit'],

            'reports.export' => ['reports.view'],

            'evaluations.template.create' => ['evaluations.view'],
            'evaluations.template.edit' => ['evaluations.view'],
            'evaluations.template.delete' => ['evaluations.template.edit'],
            'evaluations.template.assign' => ['evaluations.view'],
            'evaluations.results.view' => ['evaluations.view'],

            'faq.create' => ['faq.view'],
            'faq.edit' => ['faq.view'],
            'faq.delete' => ['faq.edit'],

            'profile.edit' => ['profile.view'],
        ];

        PermissionDependency::query()->delete();

        foreach ($dependencies as $permSlug => $requiredSlugs) {
            $permission = Permission::where('name', $permSlug)->where('guard_name', 'web')->first();
            if (! $permission) {
                continue;
            }

            foreach ($requiredSlugs as $requiredSlug) {
                $required = Permission::where('name', $requiredSlug)->where('guard_name', 'web')->first();
                if (! $required) {
                    continue;
                }

                PermissionDependency::updateOrCreate(
                    ['permission_id' => $permission->id, 'depends_on_id' => $required->id],
                );
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
