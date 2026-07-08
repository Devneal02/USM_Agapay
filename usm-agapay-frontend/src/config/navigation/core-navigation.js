import { Roles } from '@/constants/roles';
import {
  LayoutDashboard,
  Plus,
  FileText,
  Star,
  Inbox,
  ClipboardList,
  Calendar,
  BarChart3,
  Bell,
  User,
} from 'lucide-vue-next';

export const coreNavigation = {
  [Roles.CLIENT]: [
    {
      name: 'dashboard',
      labelKey: 'nav.items.dashboard',
      to: '/dashboard',
      icon: LayoutDashboard,
      group: 'Main',
    },
    {
      name: 'ticket-create',
      labelKey: 'nav.items.createTicket',
      to: '/tickets/new',
      icon: Plus,
      group: 'Main',
    },
    {
      name: 'my-tickets',
      labelKey: 'nav.items.myTickets',
      to: '/tickets',
      icon: FileText,
      group: 'Main',
    },
    {
      name: 'evaluations',
      labelKey: 'nav.items.evaluations',
      to: '/evaluations',
      icon: Star,
      group: 'Main',
    },
  ],

  [Roles.SERVICE_STAFF]: [
    {
      name: 'dashboard',
      labelKey: 'nav.items.dashboard',
      to: '/dashboard',
      icon: LayoutDashboard,
      group: 'Main',
    },
    {
      name: 'staff-assigned',
      labelKey: 'nav.items.myAssignedTickets',
      to: '/staff/assigned',
      icon: Inbox,
      group: 'Operations',
    },
    {
      name: 'office-queue',
      labelKey: 'nav.items.queue',
      to: '/office/queue',
      icon: ClipboardList,
      group: 'Operations',
    },
    {
      name: 'staff-performance',
      labelKey: 'nav.items.staffPerformance',
      to: '/reports/performance/staff',
      icon: BarChart3,
      group: 'Reports',
    },
  ],

  [Roles.OFFICE_ADMIN]: [
    {
      name: 'dashboard',
      labelKey: 'nav.items.dashboard',
      to: '/dashboard',
      icon: LayoutDashboard,
      group: 'Main',
    },
    {
      name: 'office-queue',
      labelKey: 'nav.items.queue',
      to: '/office/queue',
      icon: ClipboardList,
      group: 'Operations',
    },
    {
      name: 'all-tickets',
      labelKey: 'nav.items.allTickets',
      to: '/admin/tickets',
      icon: Inbox,
      group: 'Operations',
    },
    {
      name: 'office-schedules',
      labelKey: 'nav.items.schedules',
      to: 'DYNAMIC_OFFICE_SCHEDULES',
      icon: Calendar,
      group: 'Office',
    },
    {
      name: 'admin-dashboard',
      labelKey: 'nav.items.officeOverview',
      to: '/admin',
      icon: LayoutDashboard,
      group: 'Office',
    },
  ],

  [Roles.SYSTEM_ADMIN]: [
    {
      name: 'dashboard',
      labelKey: 'nav.items.dashboard',
      to: '/dashboard',
      icon: LayoutDashboard,
      group: 'Main',
    },
  ],
};

export const UNIVERSAL_ITEMS = [
  {
    name: 'notifications',
    labelKey: 'nav.items.notifications',
    to: '/notifications',
    icon: Bell,
    group: 'Account',
  },
  {
    name: 'profile',
    labelKey: 'nav.items.profile',
    to: '/profile',
    icon: User,
    group: 'Account',
  },
];

export function getCoreNavigation(role) {
  return coreNavigation[role] ?? [];
}
