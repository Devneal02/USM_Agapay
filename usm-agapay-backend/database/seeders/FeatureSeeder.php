<?php

namespace Database\Seeders;

use App\Domain\Feature\Models\Feature;
use Illuminate\Database\Seeder;

/**
 * FeatureSeeder
 *
 * Seeds the system-wide feature catalog.  Idempotent: existing features are
 * updated with their definitions but their runtime `status` / maintenance
 * message are left untouched, so re-seeding never clobbers an operator's
 * live choice to disable a feature or place it under maintenance.
 *
 * `module` mirrors the audit-log module vocabulary (Tickets, Evaluations,
 * Office Management, ...) so the Feature Management page can show the same
 * module classification used elsewhere in the system.
 */
class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            // ── Main ─────────────────────────────────────────────────────
            [
                'key' => 'dashboard',
                'name' => 'Dashboard',
                'description' => 'Role-specific landing dashboard.',
                'group' => 'Main',
                'module' => 'System',
                'permissions' => ['dashboard.view'],
            ],
            [
                'key' => 'notifications',
                'name' => 'Notifications',
                'description' => 'System notifications and the notification bell.',
                'group' => 'Main',
                'module' => 'System',
                'permissions' => ['notifications.view'],
            ],

            // ── Operations ───────────────────────────────────────────────
            [
                'key' => 'tickets-view',
                'name' => 'Ticket Viewing',
                'description' => 'Browse and view service request tickets.',
                'group' => 'Operations',
                'module' => 'Tickets',
                'permissions' => ['tickets.view'],
            ],
            [
                'key' => 'tickets-management',
                'name' => 'Ticket Lifecycle',
                'description' => 'Open, transfer, assign, resolve, and cancel tickets.',
                'group' => 'Operations',
                'module' => 'Tickets',
                'permissions' => [
                    'tickets.details',
                    'tickets.open',
                    'tickets.transfer',
                    'tickets.assign',
                    'tickets.resolve',
                    'tickets.cancel',
                ],
            ],
            [
                'key' => 'tickets-comments',
                'name' => 'Ticket Discussion',
                'description' => 'Read and add ticket discussion comments and attachments.',
                'group' => 'Operations',
                'module' => 'Tickets',
                'permissions' => ['tickets.comment', 'tickets.add.attachments'],
            ],
            [
                'key' => 'tickets-creation',
                'name' => 'Ticket Creation',
                'description' => 'Submit new service request tickets.',
                'group' => 'Operations',
                'module' => 'Tickets',
                'permissions' => ['tickets.create'],
            ],
            [
                'key' => 'tickets-evaluations',
                'name' => 'Ticket Evaluation',
                'description' => 'Submit satisfaction evaluations for resolved tickets.',
                'group' => 'Operations',
                'module' => 'Tickets',
                'permissions' => ['tickets.evaluate'],
            ],
            [
                'key' => 'evaluations-templates',
                'name' => 'Evaluation Templates',
                'description' => 'Create, edit, assign, and delete evaluation templates.',
                'group' => 'Operations',
                'module' => 'Evaluations',
                'permissions' => [
                    'evaluations.view',
                    'evaluations.template.create',
                    'evaluations.template.edit',
                    'evaluations.template.delete',
                    'evaluations.template.assign',
                ],
            ],
            [
                'key' => 'evaluations-results',
                'name' => 'Evaluation Results',
                'description' => 'View submitted evaluation results.',
                'group' => 'Operations',
                'module' => 'Evaluations',
                'permissions' => ['evaluations.results.view'],
            ],
            [
                'key' => 'evaluations-submit',
                'name' => 'Evaluation Submission',
                'description' => 'Submit a satisfaction evaluation form.',
                'group' => 'Operations',
                'module' => 'Evaluations',
                'permissions' => ['evaluations.submit'],
            ],
            [
                'key' => 'reports',
                'name' => 'Reports',
                'description' => 'Analytics reports, performance dashboards, and exports.',
                'group' => 'Operations',
                'module' => 'Reports',
                'permissions' => ['reports.view', 'reports.export'],
            ],
            [
                'key' => 'arta',
                'name' => 'ARTA Compliance',
                'description' => 'ARTA anti-red-tape compliance metrics and trend views.',
                'group' => 'Operations',
                'module' => 'ARTA Compliance',
                'permissions' => ['arta.view'],
            ],
            [
                'key' => 'faq-view',
                'name' => 'FAQ Viewing',
                'description' => 'Browse the frequently asked questions listings.',
                'group' => 'Operations',
                'module' => 'FAQ Management',
                'permissions' => ['faq.view'],
            ],
            [
                'key' => 'faq-management',
                'name' => 'FAQ Management',
                'description' => 'Create, edit, delete, and moderate FAQ entries.',
                'group' => 'Operations',
                'module' => 'FAQ Management',
                'permissions' => ['faq.create', 'faq.delete', 'faq.view.all'],
            ],

            // ── Management ───────────────────────────────────────────────
            [
                'key' => 'users-view',
                'name' => 'User Viewing',
                'description' => 'Browse the user directory.',
                'group' => 'Management',
                'module' => 'User Management',
                'permissions' => ['users.view'],
            ],
            [
                'key' => 'users-management',
                'name' => 'User Management',
                'description' => 'Edit and delete user accounts.',
                'group' => 'Management',
                'module' => 'User Management',
                'permissions' => ['users.edit', 'users.delete'],
            ],
            [
                'key' => 'users-impersonation',
                'name' => 'User Impersonation',
                'description' => 'Log in and act as another user.',
                'group' => 'Management',
                'module' => 'User Management',
                'permissions' => ['users.impersonate'],
            ],
            [
                'key' => 'roles-permissions',
                'name' => 'Roles & Permissions',
                'description' => 'Role creation, permission assignment, and role defaults.',
                'group' => 'Management',
                'module' => 'Access Control',
                'permissions' => [
                    'permissions.view',
                    'permissions.edit',
                    'roles.create',
                    'roles.edit',
                    'roles.clone',
                    'roles.delete',
                    'roles.assign_role',
                    'roles.restore',
                ],
            ],
            [
                'key' => 'offices-view',
                'name' => 'Office Directory',
                'description' => 'Browse the university office directory.',
                'group' => 'Management',
                'module' => 'Office Management',
                'permissions' => ['offices.view'],
            ],
            [
                'key' => 'offices-management',
                'name' => 'Office Management',
                'description' => 'Create, edit, and delete offices.',
                'group' => 'Management',
                'module' => 'Office Management',
                'permissions' => ['offices.create', 'offices.edit', 'offices.delete'],
            ],
            [
                'key' => 'office-schedules',
                'name' => 'Office Schedules',
                'description' => 'View and configure office operating schedules.',
                'group' => 'Management',
                'module' => 'Office Management',
                'permissions' => ['offices.schedule.view', 'offices.schedule.edit'],
            ],
            [
                'key' => 'office-staff',
                'name' => 'Office Staff',
                'description' => 'Assign and remove staff for offices.',
                'group' => 'Management',
                'module' => 'Office Management',
                'permissions' => ['office.staff.view', 'office.staff.add', 'office.staff.remove'],
            ],
            [
                'key' => 'office-services',
                'name' => 'Office Services',
                'description' => 'Manage the university service catalog per office.',
                'group' => 'Management',
                'module' => 'Services',
                'permissions' => [
                    'office.services.view',
                    'office.services.create',
                    'office.services.edit',
                    'office.services.delete',
                ],
            ],
            [
                'key' => 'services-availability',
                'name' => 'Service Availability',
                'description' => 'Public service availability lookup used when creating tickets.',
                'group' => 'Management',
                'module' => 'Services',
                'permissions' => ['services.available'],
            ],

            // ── System ───────────────────────────────────────────────────
            [
                'key' => 'audit-logs',
                'name' => 'Audit Logs',
                'description' => 'Central audit log reader.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['audit.view'],
            ],
            [
                'key' => 'system-logs',
                'name' => 'System Logs',
                'description' => 'Backend application error log viewer.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['system.logs.view'],
            ],
            [
                'key' => 'health',
                'name' => 'System Health',
                'description' => 'Infrastructure health checks.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['health.view'],
            ],
            [
                'key' => 'legal-manage',
                'name' => 'Legal Document Management',
                'description' => 'Create, edit, publish, and review legal documents.',
                'group' => 'System',
                'module' => 'Legal & Consent',
                'permissions' => [
                    'legal.view',
                    'legal.create',
                    'legal.edit',
                    'legal.publish',
                    'legal.history',
                ],
            ],
            [
                'key' => 'legal-public',
                'name' => 'Public Legal Pages',
                'description' => 'Public Terms, Privacy, and Cookie documents.',
                'group' => 'System',
                'module' => 'Legal & Consent',
                'permissions' => ['legal.public.view'],
            ],
            [
                'key' => 'consent',
                'name' => 'Consent Flow',
                'description' => 'User consent status and acceptance (permanently non-blockable).',
                'group' => 'System',
                'module' => 'Legal & Consent',
                'permissions' => ['consent.view', 'consent.accept'],
            ],
            [
                'key' => 'settings',
                'name' => 'Site Settings',
                'description' => 'System-wide site branding and configuration.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['settings.view', 'settings.manage'],
            ],
            [
                'key' => 'profile',
                'name' => 'Profile',
                'description' => 'User profile details and editing.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['profile.view', 'profile.edit'],
            ],
            [
                'key' => 'about',
                'name' => 'About',
                'description' => 'About page.',
                'group' => 'System',
                'module' => 'System',
                'permissions' => ['about.view'],
            ],
            [
                'key' => 'features',
                'name' => 'Feature Management',
                'description' => 'Control access to modules, menus, and system features.',
                'group' => 'System',
                'module' => 'Feature Management',
                'permissions' => ['features.view', 'features.status', 'features.history'],
            ],
        ];

        $newKeys = array_column($catalog, 'key');

        foreach ($catalog as $position => $definition) {
            $permissions = $definition['permissions'];
            unset($definition['permissions']);

            $feature = Feature::query()->firstOrNew(['key' => $definition['key']]);

            $feature->name = $definition['name'];
            $feature->description = $definition['description'];
            $feature->group = $definition['group'];
            $feature->module = $definition['module'];
            $feature->permissions = $permissions;
            $feature->order = $position + 1;

            if (! $feature->exists) {
                // Only the runtime status is defaulted on first creation;
                // existing rows keep whatever the operator last set.
                $feature->status = Feature::STATUS_ACTIVE;
                $feature->maintenance_message = null;
            }

            $feature->save();
        }

        // Remove obsolete monolithic features that were replaced by granular
        // sub-features.  Their runtime status and history are removed too.
        Feature::query()->whereNotIn('key', $newKeys)->delete();
    }
}
