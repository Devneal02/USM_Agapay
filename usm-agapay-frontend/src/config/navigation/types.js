// Types for navigation configuration (optional)
// This file can be extended with TypeScript interfaces if needed.
export type NavItem = {
  name: string;
  labelKey?: string;
  label?: string;
  to: string | { name: string };
  icon: any;
  group: string;
  permission?: string;
  badge?: number | null;
  children?: NavItem[];
};
