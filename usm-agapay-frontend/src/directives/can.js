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
 *
 * Note: this is purely a UI convenience layer. Authorization is always
 * enforced on the backend via Laravel Gates/Policies; the backend
 * returns 403 for any action the user is not permitted to take.
 */

import { ref, watchEffect } from 'vue';
import { useAuthStore } from '@/stores/auth';

/**
 * Check permission (local only, fast path).
 */
function checkPermissionLocal(el, binding) {
  const authStore = useAuthStore();
  const { value, modifiers } = binding;

  if (!value || (Array.isArray(value) && value.length === 0)) {
    el.style.display = '';
    return;
  }

  if (authStore.isSystemAdmin) {
    el.style.display = '';
    return;
  }

  const perms = Array.isArray(value) ? value : [value];
  const requireAll = modifiers.all || false;
  const negate = modifiers.not || false;
  const remove = modifiers.remove || false;

  let hasAccess;

  if (requireAll) {
    hasAccess = perms.every(perm => authStore.hasPermission(perm));
  } else {
    hasAccess = perms.some(perm => authStore.hasPermission(perm));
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
  mounted(el, binding) {
    const authStore = useAuthStore();
    const currentBinding = ref(binding);
    el._canBinding = currentBinding;

    const stop = watchEffect(() => {
      void authStore.permissions;
      checkPermissionLocal(el, currentBinding.value);
    });
    el._canStopWatch = stop;
  },
  updated(el, binding) {
    if (el._canBinding) {
      el._canBinding.value = binding;
    } else {
      checkPermissionLocal(el, binding);
    }
  },
  unmounted(el) {
    if (el._canStopWatch) {
      el._canStopWatch();
      delete el._canStopWatch;
    }
    delete el._canBinding;
  },
};
