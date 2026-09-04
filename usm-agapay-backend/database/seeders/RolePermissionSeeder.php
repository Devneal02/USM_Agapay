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
            ['slug' => 'system_admin', 'name' => 'System Administrator', 'description' => 'Full access to all system features and settings.', 'profile' => 'SYSTEM'],
            ['slug' => 'office_admin', 'name' => 'Office Admin', 'description' => 'Oversees office operations, staff, and service configuration.', 'profile' => 'OFFICE'],
            ['slug' => 'service_staff', 'name' => 'Service Staff', 'description' => 'Handles and resolves tickets assigned to their office.', 'profile' => 'STAFF'],
            ['slug' => 'client', 'name' => 'Client', 'description' => 'Students, alumni, and employees who submit service requests.', 'profile' => 'CLIENT'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['name' => $role['slug'], 'guard_name' => 'web'],
                [
                    'display_name' => $role['name'],
                    'description' => $role['description'],
                    'presentation_profile' => $role['profile'],
                ],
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
            // ── Tickets (11) ──────────────────────────────────────────────
            ['slug' => 'tickets.view', 'name' => 'View Tickets', 'description' => 'View user\'s tickets.', 'group' => 'tickets'],
            ['slug' => 'tickets.details', 'name' => 'View Ticket Details', 'description' => 'View full ticket details, discussion, and attachments.', 'group' => 'tickets'],
            ['slug' => 'tickets.create', 'name' => 'Create Ticket', 'description' => 'Submit a new service ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.open', 'name' => 'Open Ticket', 'description' => 'Accept and open an unassigned or submitted ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.transfer', 'name' => 'Transfer Ticket', 'description' => 'Transfer a ticket to another service or office.', 'group' => 'tickets'],
            ['slug' => 'tickets.resolve', 'name' => 'Resolve Ticket', 'description' => 'Resolve a ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.cancel', 'name' => 'Cancel Ticket', 'description' => 'Cancel a ticket.', 'group' => 'tickets'],
            ['slug' => 'tickets.comment', 'name' => 'Comment on Tickets', 'description' => 'Read and add ticket discussion comments.', 'group' => 'tickets'],
            ['slug' => 'tickets.add.attachments', 'name' => 'Add Ticket Attachments', 'description' => 'Upload and manage ticket attachments.', 'group' => 'tickets'],
            ['slug' => 'tickets.evaluate', 'name' => 'Evaluate Ticket', 'description' => 'Submit ticket evaluation forms.', 'group' => 'tickets'],
            ['slug' => 'tickets.assign', 'name' => 'Assign Ticket', 'description' => 'Assign staff to tickets.', 'group' => 'tickets'],

            // ── Offices (6) ───────────────────────────────────────────────
            ['slug' => 'offices.view', 'name' => 'View All Offices', 'description' => 'View all offices.', 'group' => 'offices'],
            ['slug' => 'offices.create', 'name' => 'Create Offices', 'description' => 'Create new office.', 'group' => 'offices'],
            ['slug' => 'offices.edit', 'name' => 'Edit Offices', 'description' => 'Edit office details.', 'group' => 'offices'],
            ['slug' => 'offices.delete', 'name' => 'Delete Offices', 'description' => 'Delete an office.', 'group' => 'offices'],
            ['slug' => 'offices.schedule.view', 'name' => 'View Office Schedules', 'description' => 'View office operating schedules.', 'group' => 'offices'],
            ['slug' => 'offices.schedule.edit', 'name' => 'Edit Office Schedules', 'description' => 'Configure office operating schedules.', 'group' => 'offices'],

            // ── Staff (3) ─────────────────────────────────────────────────
            ['slug' => 'office.staff.view', 'name' => 'View Office Staff', 'description' => 'View staff assigned to an office.', 'group' => 'staff'],
            ['slug' => 'office.staff.add', 'name' => 'Add Staff', 'description' => 'Add staff to offices.', 'group' => 'staff'],
            ['slug' => 'office.staff.remove', 'name' => 'Remove Staff', 'description' => 'Remove staff from offices.', 'group' => 'staff'],
            
            // ── Services (4) ──────────────────────────────────────────────
            ['slug' => 'office.services.view', 'name' => 'View Office Services', 'description' => 'View office services.', 'group' => 'services'],
            ['slug' => 'office.services.create', 'name' => 'Create Services', 'description' => 'Create new service.', 'group' => 'services'],
            ['slug' => 'office.services.edit', 'name' => 'Edit Services', 'description' => 'Edit a service.', 'group' => 'services'],
            ['slug' => 'office.services.delete', 'name' => 'Delete Services', 'description' => 'Delete a service.', 'group' => 'services'],
            ['slug' => 'services.available', 'name' => 'View Service Availability', 'description' => 'View the public service availability lookup.', 'group' => 'services'],

            // ── Users (4) ─────────────────────────────────────────────────
            ['slug' => 'users.view', 'name' => 'View Users', 'description' => 'View all users.', 'group' => 'users'],
            ['slug' => 'users.edit', 'name' => 'Edit Users', 'description' => 'Edit a user.', 'group' => 'users'],
            ['slug' => 'users.delete', 'name' => 'Delete Users', 'description' => 'Delete a user.', 'group' => 'users'],
            ['slug' => 'users.impersonate', 'name' => 'Impersonate Users', 'description' => 'Log in and act as another user.', 'group' => 'users'],

            // ── Reports (2) ───────────────────────────────────────────────
            ['slug' => 'reports.view', 'name' => 'View Reports', 'description' => 'View analytics reports.', 'group' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Export Reports', 'description' => 'Export report data.', 'group' => 'reports'],

            // ── Evaluations (7) ───────────────────────────────────────────
            ['slug' => 'evaluations.view', 'name' => 'View Evaluations', 'description' => 'View evaluation templates.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.create', 'name' => 'Create Evaluation Template', 'description' => 'Create new evaluation template.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.edit', 'name' => 'Edit Evaluation Template', 'description' => 'Edit evaluation template.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.delete', 'name' => 'Delete Evaluation Template', 'description' => 'Delete evaluation templates.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.template.assign', 'name' => 'Assign Evaluation Template', 'description' => 'Assign evaluation templates to services.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.results.view', 'name' => 'View Evaluation Results', 'description' => 'View submitted evaluation results.', 'group' => 'evaluations'],
            ['slug' => 'evaluations.submit', 'name' => 'Submit Evaluation', 'description' => 'Submit a satisfaction evaluation for a resolved ticket.', 'group' => 'evaluations'],

            // ── FAQ (4) ───────────────────────────────────────────────────
            ['slug' => 'faq.view', 'name' => 'View FAQ', 'description' => 'View FAQ listings.', 'group' => 'faq'],
            ['slug' => 'faq.create', 'name' => 'Create FAQ', 'description' => 'Create and edit FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.delete', 'name' => 'Delete FAQ', 'description' => 'Delete FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.view.all', 'name' => 'View All FAQs', 'description' => 'View all FAQ entries.', 'group' => 'faq'],

            // ── System / Standalone (11) ────────────────────────────────
            ['slug' => 'arta.view', 'name' => 'View ARTA Metrics', 'description' => 'View ARTA metrics.', 'group' => 'system'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'description' => 'Read audit log entries.', 'group' => 'reports'],
            ['slug' => 'notifications.view', 'name' => 'View Notifications', 'description' => 'View system notifications.', 'group' => 'system'],
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'description' => 'Access role-specific dashboard pages.', 'group' => 'system'],
            ['slug' => 'settings.view', 'name' => 'View Settings', 'description' => 'Access personal settings.', 'group' => 'system'],
            ['slug' => 'settings.manage', 'name' => 'Manage Site Settings', 'description' => 'Configure system-wide site branding and settings.', 'group' => 'system'],
            ['slug' => 'about.view', 'name' => 'View About', 'description' => 'Access the about page.', 'group' => 'system'],
            ['slug' => 'health.view', 'name' => 'View Health', 'description' => 'View system health checks.', 'group' => 'system'],
            ['slug' => 'system.logs.view', 'name' => 'View System Logs', 'description' => 'View backend application error logs.', 'group' => 'reports'],
            ['slug' => 'permissions.view', 'name' => 'View Permissions', 'description' => 'View roles and permissions.', 'group' => 'system'],
            ['slug' => 'profile.view', 'name' => 'View Profile', 'description' => 'View own account profile.', 'group' => 'system'],
            ['slug' => 'profile.edit', 'name' => 'Edit Profile', 'description' => 'Update own profile and avatar.', 'group' => 'system'],
            ['slug' => 'permissions.edit', 'name' => 'Edit Permissions', 'description' => 'Edit permission assignments.', 'group' => 'system'],
            ['slug' => 'roles.create', 'name' => 'Create Roles', 'description' => 'Create new roles.', 'group' => 'system'],
            ['slug' => 'roles.edit', 'name' => 'Edit Roles', 'description' => 'Edit role details and permissions.', 'group' => 'system'],
            ['slug' => 'roles.clone', 'name' => 'Clone Roles', 'description' => 'Clone an existing role.', 'group' => 'system'],
            ['slug' => 'roles.delete', 'name' => 'Delete Roles', 'description' => 'Delete custom roles.', 'group' => 'system'],
            ['slug' => 'roles.assign_role', 'name' => 'Assign Role', 'description' => 'Assign users to roles.', 'group' => 'system'],
            ['slug' => 'roles.restore', 'name' => 'Restore Role Defaults', 'description' => 'Reset a role\'s permissions to the seeder defaults.', 'group' => 'system'],

            // ── Legal & Consent (5) ────────────────────────────────
            ['slug' => 'legal.view', 'name' => 'View Legal Documents', 'description' => 'View legal documents and versions.', 'group' => 'system'],
            ['slug' => 'legal.create', 'name' => 'Create Legal Documents', 'description' => 'Create new legal document drafts.', 'group' => 'system'],
            ['slug' => 'legal.edit', 'name' => 'Edit Legal Documents', 'description' => 'Edit legal document drafts.', 'group' => 'system'],
            ['slug' => 'legal.publish', 'name' => 'Publish Legal Documents', 'description' => 'Publish legal documents.', 'group' => 'system'],
            ['slug' => 'legal.history', 'name' => 'View Legal History', 'description' => 'View legal document version history.', 'group' => 'system'],
            ['slug' => 'legal.public.view', 'name' => 'View Public Legal Pages', 'description' => 'View public legal document pages (Terms, Privacy, Cookies).', 'group' => 'system'],
            ['slug' => 'consent.view', 'name' => 'View Consent Status', 'description' => 'Read the consent acceptance status for the current user.', 'group' => 'system'],
            ['slug' => 'consent.accept', 'name' => 'Accept Consent', 'description' => 'Accept the latest Terms & Conditions and Privacy Policy.', 'group' => 'system'],

            // ── Feature Management (3) ────────────────────────────────
            ['slug' => 'features.view', 'name' => 'View Features', 'description' => 'Access the feature management page and view the feature catalog.', 'group' => 'system'],
            ['slug' => 'features.status', 'name' => 'Change Feature Status', 'description' => 'Change feature status (active / disabled / maintenance).', 'group' => 'system'],
            ['slug' => 'features.history', 'name' => 'View Feature History', 'description' => 'View feature status change history.', 'group' => 'system'],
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
        //   tickets.details → tickets.view
        //   tickets.open/transfer/resolve/cancel/comment/add.attachments/evaluate/assign → tickets.view
        //   offices.create/edit → offices.view;  offices.delete → offices.edit
        //   offices.schedule.edit → offices.schedule.view
        //   office.staff.add/remove → office.staff.view
        //   office.services.create/edit/delete → office.services.view
        //   users.edit/delete → users.view
        //   reports.export → reports.view
        //   evaluations.template.create/edit/delete/assign → evaluations.view
        //   evaluations.results.view → evaluations.view
        //   faq.edit/delete → faq.view
        //   profile.edit → profile.view

        $rolePermissions = [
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
            // System admin gets every permission except creating tickets as a
            // client. tickets.view is granted so they can browse all tickets
            // across the system (scope = all tickets via visibleTicketsQuery).
            'system_admin' => Permission::query()->pluck('name')->reject(
                fn (string $name) => in_array($name, ['tickets.create'], true),
            )->values()->all(),
        ];

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            Role::findByName($roleSlug)->syncPermissions($permSlugs);
        }

        // ── Permission Dependencies ──────────────────────────────────────
        //
        // Types:
        //   'required' — must have ALL listed prerequisites (AND, default)
        //   'any'      — must have AT LEAST ONE from the group (OR)
        //                 All entries sharing the same group_key form one OR group.
        //
        // Scope model:
        //   An action permission (create/edit/delete/assign/etc.) derives its
        //   scope from the corresponding view permission.  Where both a scoped
        //   `.view` and a global `.view.all` exist, the action requires EITHER
        //   one — modelled as a group_key = 'any' dependency.
        //
        // FAQ has both a scoped `.view` and a global `.view.all`, so its
        // action permissions use OR groups.  All other domains use simple AND
        // dependencies.
        //
        // The system-admin pages for all-tickets (/admin/tickets) and
        // all-schedules (/admin/schedules) were removed, so the tickets.view.all
        // and schedules.view.all permissions no longer exist.  Their action
        // permissions now depend on the scoped .view permission directly.
        //
        // The system-admin services page (/admin/services) was removed too, so
        // office.services.view.all no longer exists and the services actions
        // depend on the scoped .view permission directly.

        $dependencies = [
            // ── Tickets ─────────────────────────────────────────────────
            // details requires tickets.view
            ['permission' => 'tickets.details', 'depends_on' => 'tickets.view'],
            // all remaining ticket actions require tickets.details (AND)
            ['permission' => 'tickets.open',              'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.transfer',          'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.resolve',           'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.cancel',            'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.comment',           'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.add.attachments',   'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.evaluate',          'depends_on' => 'tickets.details'],
            ['permission' => 'tickets.assign',            'depends_on' => 'tickets.details'],

            // ── Offices ─────────────────────────────────────────────────
            ['permission' => 'offices.create',    'depends_on' => 'offices.view'],
            ['permission' => 'offices.edit',      'depends_on' => 'offices.view'],
            ['permission' => 'offices.delete',    'depends_on' => 'offices.view'],
            // schedule.edit requires offices.schedule.view
            ['permission' => 'offices.schedule.edit', 'depends_on' => 'offices.schedule.view'],

            // ── Office Staff ────────────────────────────────────────────
            ['permission' => 'office.staff.add',    'depends_on' => 'office.staff.view'],
            ['permission' => 'office.staff.remove', 'depends_on' => 'office.staff.view'],

            // ── Office Services ─────────────────────────────────────────
            // create/edit/delete require office.services.view
            ['permission' => 'office.services.create', 'depends_on' => 'office.services.view'],
            ['permission' => 'office.services.edit',   'depends_on' => 'office.services.view'],
            ['permission' => 'office.services.delete', 'depends_on' => 'office.services.view'],

            // ── Users ───────────────────────────────────────────────────
            ['permission' => 'users.edit',   'depends_on' => 'users.view'],
            ['permission' => 'users.delete', 'depends_on' => 'users.view'],
            ['permission' => 'users.impersonate', 'depends_on' => 'users.view'],

            // ── Reports ─────────────────────────────────────────────────
            ['permission' => 'reports.export', 'depends_on' => 'reports.view'],

            // ── Evaluations ─────────────────────────────────────────────
            ['permission' => 'evaluations.template.create', 'depends_on' => 'evaluations.view'],
            ['permission' => 'evaluations.template.edit',   'depends_on' => 'evaluations.view'],
            ['permission' => 'evaluations.template.delete', 'depends_on' => 'evaluations.view'],
            ['permission' => 'evaluations.template.assign', 'depends_on' => 'evaluations.view'],
            ['permission' => 'evaluations.results.view',    'depends_on' => 'evaluations.view'],

            // ── FAQ ─────────────────────────────────────────────────────
            // create/edit/delete require faq.view OR faq.view.all
            ['permission' => 'faq.create', 'depends_on' => 'faq.view',     'type' => 'any', 'group_key' => 'faq.view_scope'],
            ['permission' => 'faq.create', 'depends_on' => 'faq.view.all', 'type' => 'any', 'group_key' => 'faq.view_scope'],
            ['permission' => 'faq.delete', 'depends_on' => 'faq.view',     'type' => 'any', 'group_key' => 'faq.view_scope'],
            ['permission' => 'faq.delete', 'depends_on' => 'faq.view.all', 'type' => 'any', 'group_key' => 'faq.view_scope'],

            // ── Profile ─────────────────────────────────────────────────
            ['permission' => 'profile.edit', 'depends_on' => 'profile.view'],

            // ── Permissions / Roles ─────────────────────────────────────
            ['permission' => 'permissions.edit', 'depends_on' => 'permissions.view'],
            ['permission' => 'roles.create',  'depends_on' => 'permissions.view'],
            ['permission' => 'roles.edit',    'depends_on' => 'permissions.view'],
            ['permission' => 'roles.clone',   'depends_on' => 'permissions.view'],
            ['permission' => 'roles.delete',  'depends_on' => 'permissions.view'],
            ['permission' => 'roles.assign_role', 'depends_on' => 'permissions.view'],
            ['permission' => 'roles.restore', 'depends_on' => 'permissions.view'],

            // ── Legal & Consent ─────────────────────────────────────────
            ['permission' => 'legal.create',  'depends_on' => 'legal.view'],
            ['permission' => 'legal.edit',    'depends_on' => 'legal.view'],
            ['permission' => 'legal.publish', 'depends_on' => 'legal.view'],
            ['permission' => 'legal.history', 'depends_on' => 'legal.view'],
            ['permission' => 'consent.accept', 'depends_on' => 'consent.view'],

            // ── Features ─────────────────────────────────────────────────
            ['permission' => 'features.status', 'depends_on' => 'features.view'],
            ['permission' => 'features.history', 'depends_on' => 'features.view'],
        ];

        PermissionDependency::query()->delete();

        foreach ($dependencies as $dep) {
            $permission = Permission::where('name', $dep['permission'])->where('guard_name', 'web')->first();
            if (! $permission) {
                continue;
            }

            $required = Permission::where('name', $dep['depends_on'])->where('guard_name', 'web')->first();
            if (! $required) {
                continue;
            }

            PermissionDependency::updateOrCreate(
                ['permission_id' => $permission->id, 'depends_on_id' => $required->id],
                ['type' => $dep['type'] ?? 'required', 'group_key' => $dep['group_key'] ?? null],
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ── Default System Settings ──────────────────────────────────────
        \App\Domain\Settings\Models\SystemSetting::updateOrCreate(
            ['key' => 'cancellation_flag_rate_threshold'],
            ['value' => '20'],
        );
        \App\Domain\Settings\Models\SystemSetting::updateOrCreate(
            ['key' => 'cancellation_flag_window_days'],
            ['value' => '30'],
        );
    }
}
