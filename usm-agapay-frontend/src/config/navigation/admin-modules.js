import {
  Users,
  Shield,
  Building2,
  AlertTriangle,
  Star,
  BarChart3,
  ShieldAlert,
  HelpCircle,
  UserCheck,
  Activity,
  MessageSquare,
  Scale,
  FileWarning,
  Palette,
  SlidersHorizontal,
  LayoutTemplate,
  ClipboardList,
  MonitorDot,
} from "lucide-vue-next";

export const adminModules = [
  // ── Management ─────────────────────────────────────────────
  {
    name: "legal-management",
    labelKey: "nav.items.legalDocuments",
    to: "/admin/legal",
    icon: Scale,
    group: "Management",
    permission: "legal.view",
  },
  {
    name: "roles-permissions",
    labelKey: "nav.items.roles",
    to: "/admin/roles",
    icon: Shield,
    group: "Management",
    permission: "permissions.view",
  },
  {
    name: "site-settings",
    labelKey: "nav.items.brandSettings",
    to: "/admin/site",
    icon: Palette,
    group: "Management",
    permission: "settings.manage",
  },
  {
    name: "admin-settings",
    labelKey: "nav.items.siteSettings",
    icon: SlidersHorizontal,
    group: "Management",
    children: [
      {
        name: "office-management",
        labelKey: "nav.items.offices",
        to: "/admin/offices",
        icon: Building2,
        permission: "offices.view",
      },
      {
        name: "user-management",
        labelKey: "nav.items.users",
        to: "/admin/users",
        icon: Users,
        permission: "users.view",
      },
      {
        name: "feature-management",
        labelKey: "nav.items.featureManagement",
        to: "/admin/features",
        icon: SlidersHorizontal,
        permission: "features.view",
      },
      {
        name: "faq-management",
        labelKey: "nav.items.faqManagement",
        to: "/admin/faq",
        icon: MessageSquare,
        permission: "faq.view.all",
      },
    ],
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
        labelKey: "nav.items.evaluationTemplates",
        to: "/admin/evaluations",
        icon: LayoutTemplate,
        permission: "evaluations.view",
      },
      {
        name: "evaluation-results",
        labelKey: "nav.items.evaluationResults",
        to: "/admin/evaluations/results",
        icon: ClipboardList,
        permission: "evaluations.results.view",
      },
    ],
  },

  // ── Reports ────────────────────────────────────────────────
  {
    name: "arta-compliance",
    labelKey: "nav.items.artaSettings",
    to: "/admin/arta",
    icon: AlertTriangle,
    group: "Reports",
    permission: "arta.view",
  },
  {
    name: "system-reports",
    labelKey: "nav.items.systemReports",
    icon: Activity,
    group: "Reports",
    children: [
      {
        name: "audit-logs-reports",
        labelKey: "nav.items.auditLogs",
        to: "/admin/audit",
        icon: ShieldAlert,
        permission: "audit.view",
      },
      {
        name: "system-logs",
        labelKey: "nav.items.systemLogs",
        to: "/admin/system-logs",
        icon: FileWarning,
        permission: "system.logs.view",
      },
      {
        name: "system-health",
        labelKey: "nav.items.systemHealth",
        to: "/admin/health",
        icon: MonitorDot,
        permission: "health.view",
      },
    ],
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
