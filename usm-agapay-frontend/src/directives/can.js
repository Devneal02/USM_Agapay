/**
 * directives/can.js
 *
 * Vue directive for permission-based UI rendering.
 *
 * Usage:
 *   <button v-can="'tickets.create'">Create Ticket</button>
 *   <div v-can="['tickets.view', 'tickets.edit']">Show if has ANY permission</div>
 *   <div v-can.all="['tickets.view', 'tickets.edit']">Show if has ALL permissions</div>
 *   <div v-can.not="'offices.delete'">Show if does NOT have permission</div>
 *   <button v-can.remove="'tickets.delete'">Remove from DOM if no permission</button>
 *
 * The directive hides the element by setting `display: none` when the
 * user lacks the required permission(s). It reactively updates when
 * the auth store changes.
 *
 * The .remove modifier removes the element from the DOM entirely instead
 * of hiding it with CSS. Use this for action buttons that should not
 * exist in the DOM for unauthorized users.
 */

import { useAuthStore } from '@/stores/auth';

function checkPermission(el, binding) {
  const authStore = useAuthStore();
  const { value, modifiers } = binding;

  // No value = always show
  if (!value || (Array.isArray(value) && value.length === 0)) {
    el.style.display = '';
    return;
  }

  const permissions = Array.isArray(value) ? value : [value];
  const requireAll = modifiers.all || false;
  const negate = modifiers.not || false;
  const remove = modifiers.remove || false;

  let hasAccess;

  if (requireAll) {
    hasAccess = permissions.every(perm => authStore.hasPermission(perm));
  } else {
    hasAccess = permissions.some(perm => authStore.hasPermission(perm));
  }

  if (negate) {
    hasAccess = !hasAccess;
  }

  if (remove && !hasAccess) {
    el.remove();
    return;
  }

  el.style.display = hasAccess ? '' : 'none';
}

export const canDirective = {
  mounted: checkPermission,
  updated: checkPermission,
};

/**
 * Vue directive for role-based UI rendering.
 *
 * Usage:
 *   <div v-role="'system_admin'">Admin only</div>
 *   <div v-role="['office_admin', 'system_admin']">Admin or office admin</div>
 *   <div v-role.not="'client'">Not client</div>
 */
function checkRole(el, binding) {
  const authStore = useAuthStore();
  const { value, modifiers } = binding;

  if (!value) {
    el.style.display = '';
    return;
  }

  const roles = Array.isArray(value) ? value : [value];
  const negate = modifiers.not || false;

  let hasAccess = roles.includes(authStore.role);

  if (negate) {
    hasAccess = !hasAccess;
  }

  el.style.display = hasAccess ? '' : 'none';
}

export const roleDirective = {
  mounted: checkRole,
  updated: checkRole,
};
