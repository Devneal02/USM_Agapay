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
            // ── Tickets (12) ──────────────────────────────────────────────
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
            ['slug' => 'tickets.view.all', 'name' => 'View All Tickets', 'description' => 'View all tickets across offices.', 'group' => 'tickets'],

            // ── Offices (6) ───────────────────────────────────────────────
            ['slug' => 'offices.view', 'name' => 'View Offices', 'description' => 'View all offices.', 'group' => 'offices'],
            ['slug' => 'offices.create', 'name' => 'Create Offices', 'description' => 'Create new office.', 'group' => 'offices'],
            ['slug' => 'offices.edit', 'name' => 'Edit Offices', 'description' => 'Edit office details.', 'group' => 'offices'],
            ['slug' => 'offices.delete', 'name' => 'Delete Offices', 'description' => 'Delete an office.', 'group' => 'offices'],
            ['slug' => 'offices.schedule.view', 'name' => 'View Office Schedules', 'description' => 'View office operating schedules.', 'group' => 'offices'],
            ['slug' => 'offices.schedule.edit', 'name' => 'Edit Office Schedules', 'description' => 'Configure office operating schedules.', 'group' => 'offices'],

            // ── Staff (3) ─────────────────────────────────────────────────
            ['slug' => 'office.staff.view', 'name' => 'View all Staff', 'description' => 'View all staff.', 'group' => 'staff'],
            ['slug' => 'office.staff.add', 'name' => 'Add Staff', 'description' => 'Add staff to offices.', 'group' => 'staff'],
            ['slug' => 'office.staff.remove', 'name' => 'Remove Staff', 'description' => 'Remove staff from offices.', 'group' => 'staff'],
            
            // ── Services (5) ──────────────────────────────────────────────
            ['slug' => 'office.services.view', 'name' => 'View Office Services', 'description' => 'View office services.', 'group' => 'services'],
            ['slug' => 'office.services.create', 'name' => 'Create Services', 'description' => 'Create new service.', 'group' => 'services'],
            ['slug' => 'office.services.edit', 'name' => 'Edit Services', 'description' => 'Edit a service.', 'group' => 'services'],
            ['slug' => 'office.services.delete', 'name' => 'Delete Services', 'description' => 'Delete a service.', 'group' => 'services'],
            ['slug' => 'office.services.view.all', 'name' => 'View All Services', 'description' => 'View all services across offices.', 'group' => 'services'],

            // ── Users (3) ─────────────────────────────────────────────────
            ['slug' => 'users.view', 'name' => 'View Users', 'description' => 'View all users.', 'group' => 'users'],
            ['slug' => 'users.edit', 'name' => 'Edit Users', 'description' => 'Edit a user.', 'group' => 'users'],
            ['slug' => 'users.delete', 'name' => 'Delete Users', 'description' => 'Delete a user.', 'group' => 'users'],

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

            // ── FAQ (5) ───────────────────────────────────────────────────
            ['slug' => 'faq.view', 'name' => 'View FAQ', 'description' => 'View FAQ listings.', 'group' => 'faq'],
            ['slug' => 'faq.create', 'name' => 'Create FAQ', 'description' => 'Create new FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.edit', 'name' => 'Edit FAQ', 'description' => 'Edit existing FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.delete', 'name' => 'Delete FAQ', 'description' => 'Delete FAQ entries.', 'group' => 'faq'],
            ['slug' => 'faq.view.all', 'name' => 'View All FAQs', 'description' => 'View all FAQ entries.', 'group' => 'faq'],

            // ── System / Standalone (12) ────────────────────────────────
            ['slug' => 'arta.view', 'name' => 'View ARTA Metrics', 'description' => 'View ARTA metrics.', 'group' => 'system'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'description' => 'Read audit log entries.', 'group' => 'system'],
            ['slug' => 'notifications.view', 'name' => 'View Notifications', 'description' => 'View system notifications.', 'group' => 'system'],
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'description' => 'Access role-specific dashboard pages.', 'group' => 'system'],
            ['slug' => 'settings.view', 'name' => 'View Settings', 'description' => 'Access personal settings.', 'group' => 'system'],
            ['slug' => 'help.view', 'name' => 'View Help', 'description' => 'Access help and support pages.', 'group' => 'system'],
            ['slug' => 'health.view', 'name' => 'View Health', 'description' => 'View system health checks.', 'group' => 'system'],
            ['slug' => 'schedules.view.all', 'name' => 'View All Schedules', 'description' => 'View all office schedules.', 'group' => 'system'],
            ['slug' => 'permissions.view', 'name' => 'View Permissions', 'description' => 'View roles and permissions.', 'group' => 'system'],
            ['slug' => 'profile.view', 'name' => 'View Profile', 'description' => 'View own account profile.', 'group' => 'system'],
            ['slug' => 'profile.edit', 'name' => 'Edit Profile', 'description' => 'Update own profile and avatar.', 'group' => 'system'],
            ['slug' => 'permissions.edit', 'name' => 'Edit Permissions', 'description' => 'Edit permission assignments.', 'group' => 'system'],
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
        //   office.services.edit/create → office.services.view;  office.services.delete → office.services.edit
        //   users.edit/create → users.view;  users.delete → users.edit
        //   reports.export → reports.view
        //   evaluations.template.create/edit/assign → evaluations.view
        //   evaluations.template.delete → evaluations.template.edit
        //   evaluations.results.view → evaluations.view
        //   faq.create/edit → faq.view;  faq.delete → faq.edit
        //   profile.edit → profile.view

        $rolePermissions = [
            'client' => [
                'tickets.view',
                'tickets.details',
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
                'settings.view',
                'help.view',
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
                'help.view',
                'tickets.resolve',
                'tickets.cancel',
                'reports.view',
                'settings.view',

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
                'help.view',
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
            ],
            'system_admin' => Permission::query()->pluck('name')->reject(
                fn (string $name) => in_array($name, ['tickets.create', 'tickets.view'], true),
            )->values()->all(),
        ];

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            Role::findByName($roleSlug)->syncPermissions($permSlugs);
        }

        // ── Permission Dependencies ──────────────────────────────────────
        // Maps permission slug => array of required prerequisite slugs.
        $dependencies = [
            'tickets.details' => [],
            'tickets.open' => ['tickets.details'],
            'tickets.transfer' => ['tickets.details'],
            'tickets.resolve' => ['tickets.details'],
            'tickets.cancel' => ['tickets.details'],
            'tickets.comment' => ['tickets.details'],
            'tickets.add.attachments' => ['tickets.details'],
            'tickets.evaluate' => ['tickets.details'],
            'tickets.assign' => ['tickets.details'],

            'offices.create' => ['offices.view'],
            'offices.edit' => ['offices.view'],
            'offices.delete' => ['offices.view'],
            'offices.schedule.view' => [],
            'offices.schedule.edit' => ['offices.schedule.view'],

            'office.staff.add' => ['office.staff.view'],
            'office.staff.remove' => ['office.staff.view'],

            'office.services.create' => ['office.services.view'],
            'office.services.edit' => ['office.services.view'],
            'office.services.delete' => ['office.services.edit'],

            'users.edit' => ['users.view'],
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
