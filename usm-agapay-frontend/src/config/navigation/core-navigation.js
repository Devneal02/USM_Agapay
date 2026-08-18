import { Roles } from "@/constants/roles";
import { normalizeProfile } from "@/modules/presentation/profiles";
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
      group: "Main",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.myTickets",
      to: "/tickets",
      icon: FileText,
      group: "Main",
      permission: "tickets.view",
    },
    {
      name: "evaluations",
      labelKey: "nav.items.evaluations",
      to: "/evaluations",
      icon: ClipboardCheck,
      group: "Main",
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
      group: "Main",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Main",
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
      group: "Main",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Main",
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
      name: "office-services",
      labelKey: "nav.items.officeServices",
      to: "DYNAMIC_OFFICE_SERVICES",
      icon: Wrench,
      group: "Office",
      permission: "office.services.view",
    },
    {
      name: "office-staff",
      labelKey: "nav.items.officeStaff",
      to: "DYNAMIC_OFFICE_STAFF",
      icon: UserCheck,
      group: "Office",
      permission: "office.staff.view",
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
      group: "Main",
      permission: "tickets.create",
    },
    {
      name: "tickets",
      labelKey: "nav.items.tickets",
      to: "/tickets",
      icon: FileText,
      group: "Main",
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
    label: "About",
    to: "/about",
    icon: Info,
    group: "Support",
    permission: "about.view",
  },
];

// Presentation Profile → built-in role navigation. Custom roles carry a
// presentation_profile (client | staff | office | system) which decides
// which core dashboard/sidebar entries are composed; fall back to that
// profile's built-in role so a custom role always resolves navigation.
const PROFILE_BASE_ROLE = {
  client: Roles.CLIENT,
  staff: Roles.SERVICE_STAFF,
  office: Roles.OFFICE_ADMIN,
  system: Roles.SYSTEM_ADMIN,
};

/**
 * Returns the core navigation entries for a role. Built-in role slugs map
 * directly; custom roles fall back to the navigation of their presentation
 * profile (entries are still permission-filtered downstream).
 *
 * @param {string|null|undefined} role                 — user role slug
 * @param {string|null|undefined} [presentationProfile] — raw profile value
 * @returns {Array<object>}
 */
export function getCoreNavigation(role, presentationProfile) {
  const key = coreNavigation[role]
    ? role
    : PROFILE_BASE_ROLE[normalizeProfile(presentationProfile)] ?? Roles.CLIENT;

  return coreNavigation[key] ?? [];
}
