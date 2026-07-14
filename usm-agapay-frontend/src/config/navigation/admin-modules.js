import {
  Users,
  Shield,
  Building2,
  Settings,
  AlertTriangle,
  Star,
  BarChart3,
  ShieldAlert,
  HelpCircle,
  UserCheck,
} from 'lucide-vue-next';

export const adminModules = [
  // ── Management ─────────────────────────────────────────────
  {
    name: 'office-staff',
    labelKey: 'nav.items.officeStaff',
    to: '/admin/staff',
    icon: UserCheck,
    group: 'Management',
    permission: 'staff.view',
  },
  {
    name: 'office-management',
    labelKey: 'nav.items.offices',
    to: '/admin/offices',
    icon: Building2,
    group: 'Management',
    permission: 'offices.view',
  },
  {
    name: 'manage-services',
    labelKey: 'nav.items.manageServices',
    to: '/admin/services',
    icon: Settings,
    group: 'Management',
    permission: 'services.view',
  },
  {
    name: 'user-management',
    labelKey: 'nav.items.users',
    to: '/admin/users',
    icon: Users,
    group: 'Management',
    permission: 'users.view',
  },
  {
    name: 'admin-roles',
    label: 'Roles & Permissions',
    to: '/admin/roles',
    icon: Shield,
    group: 'Management',
    permission: 'permissions.edit',
  },
  {
    name: 'arta-compliance',
    labelKey: 'nav.items.artaSettings',
    to: '/admin/arta',
    icon: AlertTriangle,
    group: 'Management',
    permission: 'arta.view',
  },
  {
    name: 'evaluations-management',
    label: 'Evaluations',
    icon: Star,
    group: 'Management',
    permission: 'evaluations.view',
    children: [
      {
        name: 'evaluation-templates',
        label: 'Evaluation Templates',
        to: '/admin/evaluations',
        permission: 'evaluations.view',
      },
      {
        name: 'evaluation-results',
        label: 'Evaluation Results',
        to: '/admin/evaluations/results',
        permission: 'evaluations.results.view',
      },
      {
        name: 'template-builder',
        label: 'Template Builder',
        to: '/admin/evaluations/create',
        permission: 'evaluations.template.create',
      },
    ],
  },

  // ── Reports ────────────────────────────────────────────────
  {
    name: 'office-performance',
    labelKey: 'nav.items.officePerformance',
    to: '/reports/performance/office',
    icon: BarChart3,
    group: 'Reports',
    permission: 'reports.view',
  },
  {
    name: 'university-performance',
    labelKey: 'nav.items.universityPerformance',
    to: '/reports/performance/university',
    icon: BarChart3,
    group: 'Reports',
    permission: 'reports.view',
  },
  {
    name: 'audit-logs-reports',
    labelKey: 'nav.items.auditLogs',
    to: '/reports/performance/audit',
    icon: ShieldAlert,
    group: 'Reports',
    permission: 'audit.view',
  },

  // ── Support ────────────────────────────────────────────────
  {
    name: 'admin-faq',
    label: 'FAQ Management',
    to: '/admin/faq',
    icon: HelpCircle,
    group: 'Management',
    permission: 'faq.view',
  },
];

export function getVisibleModules(hasPermission) {
  function filterItems(items) {
    return items
      .map((item) => {
        const cloned = { ...item };

        if (cloned.children) {
          const visibleChildren = filterItems(cloned.children);
          if (visibleChildren.length === 0) return null;
          cloned.children = visibleChildren;
          return cloned;
        }

        if (!cloned.permission) return cloned;
        return hasPermission(cloned.permission) ? cloned : null;
      })
      .filter(Boolean);
  }

  return filterItems(adminModules);
}
