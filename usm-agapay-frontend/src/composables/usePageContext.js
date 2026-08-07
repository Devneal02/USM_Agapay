/**
 * composables/usePageContext.js
 *
 * Single source of "who is viewing this page" for the registry-driven
 * dashboard/report pages.
 *
 * IMPORTANT — this composable is intentionally NOT a role dispatcher.
 * It exposes three things:
 *
 *   1. `can(permission)` — a permission gate. Pages and registries use
 *      THIS to decide what may render. Never `auth.isClient` /
 *      `auth.isStaff` / `auth.hasRole()`.
 *
 *   2. `context` — a computed bag of *business facts* derived from
 *      permissions and the user profile. Context describes the caller's
 *      working situation (does this user operate an office? may they
 *      resolve tickets? are they impersonating?), so registries can match
 *      widgets without ever switching on a role name.
 *
 *   3. `profile` — the user's Presentation Profile id (client | staff |
 *      office | system). Presentation is composition metadata ONLY — it
 *      never authorizes an action; permission gates always come first.
 *
 * The raw `role` string is still exposed as plain data — it is fine to
 * render labels from it, just not to branch page structure on it.
 */

import { computed } from "vue";
import { useAuthStore } from "@/stores/auth";

export function usePageContext() {
  const auth = useAuthStore();

  const can = (permission) => auth.hasPermission(permission);

  const context = computed(() => {
    const offices = auth.user?.offices ?? [];

    return {
      // raw role — data only, never a branch condition in pages
      role: auth.role,
      isImpersonating: auth.isImpersonating,

      // presentation profile — composition metadata, not authorization
      profileId: auth.presentationProfile,

      // business context
      offices,
      officeIds: offices.map((o) => o.id),
      hasOffice: offices.length > 0,

      // capability flags derived from permissions (NOT from role names)
      canCreateTickets: auth.hasPermission("tickets.create"),
      canResolveTickets: auth.hasPermission("tickets.resolve"),
      canManageOffice: auth.hasPermission("tickets.assign") || auth.hasPermission("tickets.transfer"),
      canViewReports: auth.hasPermission("reports.view"),
      canAdminister: auth.hasPermission("users.view"),
    };
  });

  return { auth, can, context, profile: auth.presentationProfile };
}
