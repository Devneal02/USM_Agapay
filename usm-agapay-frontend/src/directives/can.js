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

import { ref, watchEffect } from 'vue';
import { useAuthStore } from '@/stores/auth';

function checkPermission(el, binding) {
  const authStore = useAuthStore();
  const { value, modifiers } = binding;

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
  mounted(el, binding) {
    const authStore = useAuthStore();
    const currentBinding = ref(binding);
    el._canBinding = currentBinding;

    const stop = watchEffect(() => {
      void authStore.permissions;
      checkPermission(el, currentBinding.value);
    });
    el._canStopWatch = stop;
  },
  updated(el, binding) {
    if (el._canBinding) {
      el._canBinding.value = binding;
    } else {
      checkPermission(el, binding);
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
  mounted(el, binding) {
    const authStore = useAuthStore();
    const currentBinding = ref(binding);
    el._roleBinding = currentBinding;

    const stop = watchEffect(() => {
      void authStore.role;
      checkRole(el, currentBinding.value);
    });
    el._roleStopWatch = stop;
  },
  updated(el, binding) {
    if (el._roleBinding) {
      el._roleBinding.value = binding;
    } else {
      checkRole(el, binding);
    }
  },
  unmounted(el) {
    if (el._roleStopWatch) {
      el._roleStopWatch();
      delete el._roleStopWatch;
    }
    delete el._roleBinding;
  },
};
