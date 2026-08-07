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
  MessageSquare,
  Calendar,
  FileText,
  Scale,
} from "lucide-vue-next";
import { Roles } from "@/constants/roles";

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
    name: "manage-services",
    labelKey: "nav.items.serviceManagement",
    to: "/admin/services",
    icon: Wrench,
    group: "Management",
    permission: "office.services.view.all",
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
    name: "admin-faq",
    labelKey: "nav.items.faqManagement",
    to: "/admin/faq",
    icon: MessageSquare,
    group: "Management",
    permission: "faq.view.all",
  },
  {
    name: "schedule-management",
    labelKey: "nav.items.scheduleManagement",
    to: "/admin/schedules",
    icon: Calendar,
    group: "Management",
    permission: "schedules.view.all",
  },
  {
    name: "ticket-management",
    labelKey: "nav.items.ticketManagement",
    to: "/admin/tickets",
    icon: FileText,
    group: "Management",
    permission: "tickets.view.all",
  },
  {
    name: "legal-management",
    labelKey: "nav.items.legalDocuments",
    to: "/admin/legal",
    icon: Scale,
    group: "Management",
    permission: "legal.view",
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
        permission: "evaluations.view",
      },
      {
        name: "evaluation-template-builder",
        labelKey: "nav.items.templateBuilder",
        to: "/admin/evaluations/create",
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
    labelKey: "Site Settings",
    to: "/admin/site",
    icon: FileText,
    group: "Management",
    permission: "settings.view",
    roles: [Roles.SYSTEM_ADMIN],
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
    name: "audit-logs-reports",
    labelKey: "nav.items.auditLogs",
    to: "/admin/audit",
    icon: ShieldAlert,
    group: "Reports",
    permission: "audit.view",
  }
];

export function getVisibleModules(hasPermission, role) {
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

        if (cloned.roles && role && !cloned.roles.includes(role)) return null;
        if (!cloned.permission) return cloned;
        return hasPermission(cloned.permission) ? cloned : null;
      })
      .filter(Boolean);
  }

  return filterItems(adminModules);
}
