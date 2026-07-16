# Frontend Changelog

## RBAC Enhancement — USM Agapay

**Date:** 2026-07-09
**Status:** Implementation Complete

---

## Summary

Enhanced the frontend RBAC implementation with permission dependency enforcement, user permission viewer, permission/role directives, and consolidated route permission mapping.

---

## Pages Modified

| Page | File | Changes |
|------|------|---------|
| Role Management | `src/views/admin/RoleManagement.vue` | Added dependency summary banner, enhanced dependency badges, auto-added dependency indicators |
| User Management | `src/views/admin/AdminUsers.vue` | Added "View Permissions" action, permissions modal with grouped display |
| Router | `src/router/index.js` | Consolidated `routePermissions` map into route `meta.permission` fields |

---

## Components Modified

| Component | File | Changes |
|-----------|------|---------|
| App Layout | `src/layouts/AppLayout.vue` | No changes (already permission-gated) |
| Admin Modules | `src/config/navigation/admin-modules.js` | No changes (already uses `getVisibleModules`) |
| Core Navigation | `src/config/navigation/core-navigation.js` | No changes (already role-based) |

---

## Stores Modified

| Store | File | Changes |
|-------|------|---------|
| Spotie Roles | `src/stores/spotieRoles.js` | Already enhanced with dependency methods (previous implementation) |
| Users | `src/stores/users.js` | No changes needed |
| Auth | `src/stores/auth.js` | No changes needed (already has `hasPermission()`) |

---

## New Files Created

| File | Purpose |
|------|---------|
| `src/directives/can.js` | `v-can` and `v-role` directives for permission/role-based UI rendering |

---

## Dependency UI Implemented

### RoleManagement.vue Enhancements

1. **Dependency Summary Banner**
   - Shows when prerequisites are auto-selected
   - Displays count and names of auto-added dependencies
   - Amber-colored banner with link icon

2. **Enhanced Permission Badges**
   - "requires N" badge (amber) — shows count of direct prerequisites
   - "locked" badge (blue) — shows when permission is required by another selected permission
   - "enables N" badge (green) — shows count of dependents this permission unlocks

3. **Dependency Details**
   - Shows prerequisite names when permission is selected
   - Shows "Auto-added (dependency)" indicator for auto-selected prerequisites
   - Hover tooltips for full dependency lists

4. **Auto-Selection Logic**
   - Selecting a permission auto-selects all transitive prerequisites
   - Deselecting a permission auto-deselects all transitive dependents
   - Group select/deselect respects dependency chains

### AdminUsers.vue Enhancements

1. **View Permissions Action**
   - Added to both desktop table and mobile card views
   - Opens modal showing user's inherited permissions

2. **Permissions Modal**
   - Shows role badge with description
   - Groups permissions by domain (Tickets, Offices, Services, etc.)
   - Displays permission count
   - Color-coded permission badges

---

## API Changes Required

### Existing Endpoints (No Changes)

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/admin/roles` | GET | Fetch all roles with permissions |
| `/admin/roles/permissions` | GET | Fetch all available permissions |
| `/admin/roles/dependencies` | GET | Fetch permission dependency rules |
| `/admin/roles/:id` | PUT | Update role permissions |

### No New Endpoints Required

All frontend changes consume existing backend APIs. The User Permission Viewer reads permissions from the roles store (which fetches from `/admin/roles`), not from a per-user endpoint.

---

## Directive Usage

### v-can Directive

```vue
<!-- Single permission -->
<button v-can="'tickets.create'">Create Ticket</button>

<!-- ANY of multiple permissions -->
<div v-can="['tickets.view', 'tickets.edit']">Show if has any</div>

<!-- ALL of multiple permissions -->
<div v-can.all="['tickets.view', 'tickets.edit']">Show if has all</div>

<!-- Negate (show if NOT having permission) -->
<div v-can.not="'tickets.delete'">Show if no delete</div>
```

### v-role Directive

```vue
<!-- Single role -->
<div v-role="'system_admin'">Admin only</div>

<!-- Multiple roles -->
<div v-role="['office_admin', 'system_admin']">Admin or office admin</div>

<!-- Negate -->
<div v-role.not="'client'">Not client</div>
```

---

## Route Permission Consolidation

### Before (Two Places)

```js
// Route definition
{ path: "/tickets", name: "tickets", meta: { requiresAuth: true } }

// Separate map
const routePermissions = {
  tickets: "tickets.view",
  // ...
};
```

### After (Single Source)

```js
// Route definition with permission in meta
{ 
  path: "/tickets", 
  name: "tickets", 
  meta: { 
    requiresAuth: true, 
    permission: "tickets.view" 
  } 
}
```

### Guard Simplified

```js
// Before
const requiredPermission = to.meta?.permission ?? routePermissions[to.name];

// After
const requiredPermission = to.meta?.permission;
```

---

## Regression Risks

| Risk | Mitigation |
|------|------------|
| Route permission changes | All routes verified to have correct `meta.permission` values |
| Directive performance | Directives use simple array checks, no heavy computation |
| i18n keys missing | Added `admin.users.viewPermissions` and `admin.users.permissionsModal.*` keys to `en.json` |
| Build errors | Frontend build passes successfully |

---

## Deployment Considerations

1. **No Backend Changes Required** — All changes are frontend-only
2. **No Database Migrations** — Uses existing permission/role data
3. **i18n Keys** — Ensure `tl.json` and `ceb.json` are updated with new keys
4. **Cache Clear** — May need to clear browser cache for new directives to load
5. **Testing** — Verify permission dependency auto-selection in Role Management UI
