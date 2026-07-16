import {
  Users,
  Shield,
  Building2,
  Wrench,
  AlertTriangle,
  Star,
  BarChart3,
  ShieldAlert,
  HelpCircle,
  UserCheck,
  Activity,
} from "lucide-vue-next";

export const adminModules = [
  // ── Management ─────────────────────────────────────────────
  {
    name: "office-management",
    labelKey: "nav.items.offices",
    to: "/admin/offices",
    icon: Building2,
    group: "Management",
    permission: "offices.view",
  },
  {
    name: "office-staff",
    labelKey: "nav.items.officeStaff",
    to: "/admin/staff",
    icon: UserCheck,
    group: "Management",
    permission: "staff.view",
  },
  {
    name: "manage-services",
    labelKey: "nav.items.manageServices",
    to: "/admin/services",
    icon: Wrench,
    group: "Management",
    permission: "services.view",
  },
  {
    name: "user-management",
    labelKey: "nav.items.users",
    to: "/admin/users",
    icon: Users,
    group: "Management",
    permission: "users.view",
  },
  {
    name: "roles-permissions",
    labelKey: "nav.items.roles",
    to: "/admin/roles",
    icon: Shield,
    group: "Management",
    permission: "permissions.edit",
  },
  {
    name: "arta-compliance",
    labelKey: "nav.items.artaSettings",
    to: "/admin/arta",
    icon: AlertTriangle,
    group: "Management",
    permission: "arta.view",
  },
  {
    name: "evaluations-management",
    labelKey: "nav.items.evaluations",
    icon: Star,
    group: "Management",
    permission: "evaluations.view",
    children: [
      {
        name: "evaluation-templates",
        labelKey: "nav.items.evaluationBuilder",
        to: "/admin/evaluations",
        permission: "evaluations.view",
      },
      {
        name: "evaluation-results",
        labelKey: "nav.items.evaluationResults",
        to: "/admin/evaluations/results",
        permission: "evaluations.results.view",
      },
    ],
  },

  // ── Reports ────────────────────────────────────────────────
  {
    name: "office-performance",
    labelKey: "nav.items.officePerformance",
    to: "/reports/performance/office",
    icon: BarChart3,
    group: "Reports",
    permission: "reports.performance.office",
  },
  {
    name: "audit-logs-reports",
    labelKey: "nav.items.auditLogs",
    to: "/admin/audit",
    icon: ShieldAlert,
    group: "Reports",
    permission: "audit.view",
  },

  // ── Support ────────────────────────────────────────────────
  {
    name: "admin-faq",
    labelKey: "nav.items.faqManagement",
    to: "/admin/faq",
    icon: HelpCircle,
    group: "Support",
    permission: "faq.view",
  },

  // ── System ─────────────────────────────────────────────────
  {
    name: "admin-health",
    labelKey: "nav.items.systemHealth",
    to: "/admin/health",
    icon: Activity,
    group: "System",
    permission: "health.view",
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
