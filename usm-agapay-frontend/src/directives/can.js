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
 * Resource-aware usage (checks both permission + business logic):
 *   <button v-can="'tickets.assign'" v-can-resource="`ticket:${ticketId}`">Assign</button>
 *   <button v-can="'tickets.open'" v-can-resource="`ticket:${ticketId}`">Open</button>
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

/**
 * Parse the resource value to extract resource type and ID.
 * Format: "ticket:01HZ..." or "ticket"
 * @param {string} resourceValue
 * @returns {{ type: string, id: string|null }}
 */
function parseResource(resourceValue) {
  if (!resourceValue) return { type: null, id: null };
  const [type, id] = resourceValue.split(':');
  return { type: type || null, id: id || null };
}

/**
 * Read resource value from the element (set by v-can-resource directive).
 * Uses a reactive ref so watchEffect re-runs when the value changes.
 */
function getReactiveResource(el) {
  if (!el._canResourceRef) {
    el._canResourceRef = ref(el._canResource || null);
  }
  return el._canResourceRef;
}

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

/**
 * Check permission with resource context (async, calls backend).
 */
async function checkPermissionWithResource(el, binding, resourceValue) {
  const authStore = useAuthStore();
  const { value, modifiers } = binding;

  if (!value || (Array.isArray(value) && value.length === 0)) {
    el.style.display = '';
    return;
  }

  const perms = Array.isArray(value) ? value : [value];
  const requireAll = modifiers.all || false;
  const negate = modifiers.not || false;
  const remove = modifiers.remove || false;
  const { type, id } = parseResource(resourceValue);

  // System admin bypasses all checks
  if (authStore.isSystemAdmin) {
    el.style.display = '';
    return;
  }

  let hasAccess;

  if (type && id) {
    // Resource-aware check: call backend for each permission
    const results = await authStore.canAny(perms, type, id);

    if (requireAll) {
      hasAccess = perms.every(perm => results[perm]?.allowed);
    } else {
      hasAccess = perms.some(perm => results[perm]?.allowed);
    }
  } else {
    // No resource, fall back to local permission check
    if (requireAll) {
      hasAccess = perms.every(perm => authStore.hasPermission(perm));
    } else {
      hasAccess = perms.some(perm => authStore.hasPermission(perm));
    }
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

    const resourceRef = getReactiveResource(el);

    const stop = watchEffect(async () => {
      void authStore.permissions;
      const resourceValue = resourceRef.value;

      if (resourceValue) {
        await checkPermissionWithResource(el, currentBinding.value, resourceValue);
      } else {
        checkPermissionLocal(el, currentBinding.value);
      }
    });
    el._canStopWatch = stop;
  },
  updated(el, binding) {
    if (el._canBinding) {
      el._canBinding.value = binding;
    } else {
      const resourceRef = getReactiveResource(el);
      const resourceValue = resourceRef.value;
      if (resourceValue) {
        checkPermissionWithResource(el, binding, resourceValue);
      } else {
        checkPermissionLocal(el, binding);
      }
    }
  },
  unmounted(el) {
    if (el._canStopWatch) {
      el._canStopWatch();
      delete el._canStopWatch;
    }
    delete el._canBinding;
    delete el._canResourceRef;
  },
};

/**
 * v-can-resource directive
 *
 * Stores the resource identifier on the element so v-can can read it.
 * Must be used alongside v-can:
 *   <button v-can="'tickets.open'" v-can-resource="`ticket:${id}`">Open</button>
 */
export const canResourceDirective = {
  mounted(el, binding) {
    el._canResource = binding.value || null;
    // Initialize the reactive ref (created lazily by canDirective if needed)
    if (el._canResourceRef) {
      el._canResourceRef.value = binding.value || null;
    }
  },
  updated(el, binding) {
    el._canResource = binding.value || null;
    if (el._canResourceRef) {
      el._canResourceRef.value = binding.value || null;
    }
  },
  unmounted(el) {
    delete el._canResource;
    delete el._canResourceRef;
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
