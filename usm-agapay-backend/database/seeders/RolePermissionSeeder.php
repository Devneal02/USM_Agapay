<?php

namespace Database\Seeders;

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

        $permissions = [
            ['slug' => 'tickets.view', 'name' => 'View Tickets', 'description' => 'View ticket queues and ticket details.'],
            ['slug' => 'tickets.create', 'name' => 'Create Ticket', 'description' => 'Submit a new service ticket.'],
            ['slug' => 'tickets.update', 'name' => 'Update Ticket', 'description' => 'Edit ticket status and operational details.'],
            ['slug' => 'tickets.claim', 'name' => 'Claim Ticket', 'description' => 'Claim an unassigned ticket.'],
            ['slug' => 'tickets.assign', 'name' => 'Assign Ticket', 'description' => 'Assign tickets to service staff.'],
            ['slug' => 'tickets.transfer', 'name' => 'Transfer Ticket', 'description' => 'Transfer a ticket to another service or office.'],
            ['slug' => 'tickets.resolve', 'name' => 'Resolve Ticket', 'description' => 'Mark a ticket as resolved.'],
            ['slug' => 'tickets.cancel', 'name' => 'Cancel Ticket', 'description' => 'Cancel a ticket.'],
            ['slug' => 'tickets.comment', 'name' => 'Comment on Tickets', 'description' => 'Read and add ticket discussion comments.'],
            ['slug' => 'tickets.attachments.manage', 'name' => 'Manage Ticket Attachments', 'description' => 'Upload and download ticket attachments.'],
            ['slug' => 'tickets.evaluate', 'name' => 'Evaluate Ticket', 'description' => 'Access and submit ticket evaluation forms.'],
            ['slug' => 'tickets.evaluation_template.view', 'name' => 'View Ticket Evaluation Template', 'description' => 'Load the evaluation template assigned to a resolved ticket.'],
            ['slug' => 'offices.view', 'name' => 'View Offices', 'description' => 'View office listings and profiles.'],
            ['slug' => 'offices.manage', 'name' => 'Manage Offices', 'description' => 'Create, update, and deactivate offices.'],
            ['slug' => 'offices.staff.view', 'name' => 'View Office Staff', 'description' => 'View and search staff assigned to an office.'],
            ['slug' => 'offices.staff.manage', 'name' => 'Manage Office Staff', 'description' => 'Add or remove staff from offices.'],
            ['slug' => 'offices.schedules.view', 'name' => 'View Office Schedules', 'description' => 'View office operating schedules.'],
            ['slug' => 'offices.schedules.manage', 'name' => 'Manage Office Schedules', 'description' => 'Configure office operating schedules.'],
            ['slug' => 'services.view', 'name' => 'View Services', 'description' => 'View available university services.'],
            ['slug' => 'services.manage', 'name' => 'Manage Services', 'description' => 'Create and update services offered by offices.'],
            ['slug' => 'services.evaluation_templates.assign', 'name' => 'Assign Service Evaluation Templates', 'description' => 'Assign evaluation templates to services.'],
            ['slug' => 'users.view', 'name' => 'View Users', 'description' => 'View user accounts and profiles.'],
            ['slug' => 'users.manage', 'name' => 'Manage Users', 'description' => 'Create, update, suspend, and disable user accounts.'],
            ['slug' => 'roles.manage', 'name' => 'Manage Roles', 'description' => 'Assign and manage user roles and permissions.'],
            ['slug' => 'reports.view', 'name' => 'View Reports', 'description' => 'View analytics reports and snapshots.'],
            ['slug' => 'reports.performance.staff', 'name' => 'View Staff Performance', 'description' => 'View staff performance reports.'],
            ['slug' => 'reports.performance.office', 'name' => 'View Office Performance', 'description' => 'View office performance reports.'],
            ['slug' => 'reports.performance.university', 'name' => 'View University Performance', 'description' => 'View university-wide performance reports.'],
            ['slug' => 'reports.audit.view', 'name' => 'View Audit Reports', 'description' => 'View audit-focused performance reports.'],
            ['slug' => 'reports.export', 'name' => 'Export Reports', 'description' => 'Export report data.'],
            ['slug' => 'evaluations.manage', 'name' => 'Manage Evaluations', 'description' => 'Create and manage evaluation templates.'],
            ['slug' => 'evaluations.results.view', 'name' => 'View Evaluation Results', 'description' => 'View submitted evaluation results.'],
            ['slug' => 'evaluations.submit', 'name' => 'Submit Evaluation', 'description' => 'Submit a satisfaction evaluation for a resolved ticket.'],
            ['slug' => 'arta.view', 'name' => 'View ARTA Metrics', 'description' => 'View ARTA compliance metrics.'],
            ['slug' => 'arta.manage', 'name' => 'Manage ARTA', 'description' => 'Configure and update ARTA compliance records.'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'description' => 'Read audit log entries.'],
            ['slug' => 'notifications.view', 'name' => 'View Notifications', 'description' => 'View system notifications.'],
            ['slug' => 'notifications.manage', 'name' => 'Manage Notifications', 'description' => 'Mark notifications as read.'],
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'description' => 'Access role-specific dashboard pages.'],
            ['slug' => 'health.view', 'name' => 'View Health', 'description' => 'View system health checks.'],
            ['slug' => 'profile.view', 'name' => 'View Profile', 'description' => 'View own account profile.'],
            ['slug' => 'profile.manage', 'name' => 'Manage Profile', 'description' => 'Update own profile and avatar.'],
            ['slug' => 'settings.view', 'name' => 'View Settings', 'description' => 'Access personal settings.'],
            ['slug' => 'help.view', 'name' => 'View Help', 'description' => 'Access help and support pages.'],
            ['slug' => 'system.manage', 'name' => 'Manage System Settings', 'description' => 'Manage global system configuration.'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission['slug'], 'guard_name' => 'web'],
                ['display_name' => $permission['name'], 'description' => $permission['description']],
            );
        }

        $rolePermissions = [
            'system_admin' => Permission::query()->pluck('name')->all(),
            'office_admin' => [
                'profile.view',
                'profile.manage',
                'settings.view',
                'help.view',
                'dashboard.view',
                'tickets.view',
                'tickets.update',
                'tickets.claim',
                'tickets.assign',
                'tickets.transfer',
                'tickets.resolve',
                'tickets.cancel',
                'tickets.comment',
                'tickets.attachments.manage',
                'offices.view',
                'offices.staff.view',
                'offices.staff.manage',
                'offices.schedules.view',
                'offices.schedules.manage',
                'services.manage',
                'services.view',
                'services.evaluation_templates.assign',
                'users.view',
                'reports.view',
                'reports.performance.office',
                'reports.export',
                'evaluations.manage',
                'evaluations.results.view',
                'arta.view',
                'arta.manage',
                'notifications.view',
                'notifications.manage',
            ],
            'service_staff' => [
                'profile.view',
                'profile.manage',
                'settings.view',
                'help.view',
                'dashboard.view',
                'tickets.view',
                'tickets.claim',
                'tickets.update',
                'tickets.resolve',
                'tickets.cancel',
                'tickets.comment',
                'tickets.attachments.manage',
                'offices.view',
                'offices.schedules.view',
                'services.view',
                'reports.view',
                'reports.performance.staff',
                'notifications.view',
                'notifications.manage',
                'arta.view',
            ],
            'client' => [
                'profile.view',
                'profile.manage',
                'settings.view',
                'help.view',
                'dashboard.view',
                'tickets.view',
                'tickets.create',
                'tickets.cancel',
                'tickets.comment',
                'tickets.attachments.manage',
                'tickets.evaluate',
                'tickets.evaluation_template.view',
                'services.view',
                'offices.view',
                'evaluations.submit',
                'notifications.view',
                'notifications.manage',
            ],
        ];

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            Role::findByName($roleSlug)->syncPermissions($permSlugs);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
