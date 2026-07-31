import { Roles } from "@/constants/roles";
import {
  LayoutDashboard,
  Plus,
  FileText,
  Calendar,
  BarChart3,
  Bell,
  User,
  Settings,
  HelpCircle,
  LifeBuoy,
  UserCheck,
  Wrench,
  Star,
  ClipboardCheck,
  Info,
} from "lucide-vue-next";

export const coreNavigation = {
  // ── Client ───────────────────────────────────────────────────
  [Roles.CLIENT]: [
    // Main
    {
      name: "dashboard",
      labelKey: "nav.items.dashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Main",
      permission: "dashboard.view",
    },
    // Operations
    {
      name: "ticket-create",
      labelKey: "nav.items.createTicket",
      to: "/tickets/new",
      icon: Plus,
      group: "Operations",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.myTickets",
      to: "/tickets",
      icon: FileText,
      group: "Operations",
      permission: "tickets.view",
    },
    {
      name: "evaluations",
      labelKey: "nav.items.evaluations",
      to: "/evaluations",
      icon: ClipboardCheck,
      group: "Operations",
      permission: "evaluations.submit",
    },
  ],

  // ── Service Staff ─────────────────────────────────────────────
  [Roles.SERVICE_STAFF]: [
    // Main
    {
      name: "dashboard",
      labelKey: "nav.items.dashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Main",
      permission: "dashboard.view",
    },
    // Operations
    {
      name: "ticket-create",
      labelKey: "nav.items.createTicket",
      to: "/tickets/new",
      icon: Plus,
      group: "Operations",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Operations",
      permission: "tickets.view",
    },
    // Office
    {
      name: "office-schedules",
      labelKey: "nav.items.schedules",
      to: "DYNAMIC_OFFICE_SCHEDULES",
      icon: Calendar,
      group: "Office",
      permission: "offices.schedule.view",
    },
    // Reports
    {
      name: "reports",
      labelKey: "nav.items.reports",
      to: "/reports",
      icon: BarChart3,
      group: "Reports",
      permission: "reports.view",
    },
  ],

  // ── Office Admin ──────────────────────────────────────────────
  [Roles.OFFICE_ADMIN]: [
    // Main
    {
      name: "dashboard",
      labelKey: "nav.items.dashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Main",
      permission: "dashboard.view",
    },
    // Operations
    {
      name: "ticket-create",
      labelKey: "nav.items.createTicket",
      to: "/tickets/new",
      icon: Plus,
      group: "Operations",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Operations",
      permission: "tickets.view",
    },
    // Office
    {
      name: "office-schedules",
      labelKey: "nav.items.schedules",
      to: "DYNAMIC_OFFICE_SCHEDULES",
      icon: Calendar,
      group: "Office",
      permission: "offices.schedule.view",
    },
    {
      name: "office-staff",
      labelKey: "nav.items.officeStaff",
      to: "/office/staff",
      icon: UserCheck,
      group: "Office",
      permission: "office.staff.view",
    },
    {
      name: "office-services",
      labelKey: "nav.items.officeServices",
      to: "/office/services",
      icon: Wrench,
      group: "Office",
      permission: "office.services.view",
    },
    // Reports
    {
      name: "reports",
      labelKey: "nav.items.reports",
      to: "/reports",
      icon: BarChart3,
      group: "Reports",
      permission: "reports.view",
    },
  ],

  // ── System Admin ──────────────────────────────────────────────
  [Roles.SYSTEM_ADMIN]: [
    // Main
    {
      name: "dashboard",
      labelKey: "nav.items.dashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Main",
      permission: "dashboard.view",
    },
    // Operations
    {
      name: "ticket-create",
      labelKey: "nav.items.createTicket",
      to: "/tickets/new",
      icon: Plus,
      group: "Operations",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Operations",
      permission: "tickets.view",
    },
    // Reports
    {
      name: "reports",
      labelKey: "nav.items.reports",
      to: "/reports",
      icon: BarChart3,
      group: "Reports",
      permission: "reports.view",
    },
  ],
};

export const UNIVERSAL_ITEMS = [
  {
    name: "help",
    labelKey: "nav.items.help",
    to: "/help",
    icon: LifeBuoy,
    group: "Support",
    permission: "help.view",
  },
  {
    name: "faq",
    labelKey: "nav.items.faq",
    to: "/faq",
    icon: HelpCircle,
    group: "Support",
    permission: "faq.view",
  },
  {
    name: "notifications",
    labelKey: "nav.items.notifications",
    to: "/notifications",
    icon: Bell,
    group: "Account",
    permission: "notifications.view",
  },
  {
    name: "profile",
    labelKey: "nav.items.profile",
    to: "/profile",
    icon: User,
    group: "Account",
    permission: "profile.view",
  },
  {
    name: "settings",
    labelKey: "nav.items.settings",
    to: "/settings",
    icon: Settings,
    group: "Account",
    permission: "settings.view",
  },
  {
    name: "about",
    label: "About USM Agapay",
    to: "/about",
    icon: Info,
    group: "Support",
  },
];

export function getCoreNavigation(role) {
  return coreNavigation[role] ?? [];
}
