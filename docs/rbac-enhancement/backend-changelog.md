# Backend Changelog

## RBAC Enhancement — USM Agapay

**Date:** 2026-07-09
**Status:** Implementation Complete

---

## Executive Summary

This changelog documents all backend changes for the RBAC Enhancement, covering Phases 0-3, 6, and 7 of the migration order. The changes implement:

- **Phase 0**: RoleSyncService, UserObserver, PermissionDependencyService, SyncRolesCommand
- **Phase 1**: Policy permission corrections
- **Phase 2**: Audit trail for role permission changes
- **Phase 3**: Permission Groups database entity
- **Phase 6**: Individual permission overrides (per-user direct permissions)
- **Phase 7**: tickets.delete permission, RolePolicy

---

## Files Modified

### New Files Created (12)

| File | Purpose |
|------|---------|
| `app/Domain/Auth/Services/PermissionDependencyService.php` | Centralised dependency resolution (BFS), validation, and cycle detection |
| `app/Domain/Auth/Services/RoleSyncService.php` | Transaction-wrapped role sync between `role` column and Spatie pivot |
| `app/Domain/Auth/Services/RoleService.php` | Role update logic with dependency enforcement, audit logging, and RBAC notifications |
| `app/Domain/Auth/Services/UserPermissionService.php` | Per-user permission grant/revoke with dependency enforcement and notifications |
| `app/Domain/Auth/Observers/UserObserver.php` | Safety net: auto-syncs Spatie role when `role` column changes outside RoleSyncService |
| `app/Console/Commands/SyncRolesCommand.php` | `rbac:sync-roles` — audits and fixes drift between `role` column and Spatie |
| `app/Policies/RolePolicy.php` | Policy for `Spatie\Permission\Models\Role` — gates `roles.view` and `roles.manage` |
| `app/Http/Requests/SystemAdmin/UpdateRoleRequest.php` | Form request for `PUT /admin/roles/{role}` |
| `app/Http/Requests/SystemAdmin/UpdateUserRoleRequest.php` | Form request for `PUT /admin/users/{user}/role` |
| `app/Http/Requests/SystemAdmin/GrantPermissionRequest.php` | Form request for `POST /admin/users/{user}/permissions` |
| `app/Http/Requests/SystemAdmin/RevokePermissionRequest.php` | Form request for `DELETE /admin/users/{user}/permissions/{slug}` |
| `app/Http/Requests/SystemAdmin/BulkUpdateUserRoleRequest.php` | Form request for `POST /admin/users/bulk-role` |

### Existing Files Modified (14)

| File | Changes |
|------|---------|
| `app/Domain/Auth/Models/PermissionDependency.php` | Added `booted()` with `saving` event: prevents self-dependency and circular dependencies via DFS cycle check |
| `app/Domain/Auth/Models/User.php` | Added `booted()` to register `UserObserver`; added import |
| `app/Domain/Auth/Services/GoogleAuthService.php` | Injected `RoleSyncService`; delegates `syncRoles` call to service |
| `app/Domain/Auth/Services/DemoAuthService.php` | Injected `RoleSyncService`; delegates `syncRoles` call to service |
| `app/Http/Controllers/SystemAdmin/RoleController.php` | Thin controller: delegates to `RoleService`; uses `UpdateRoleRequest`; eager-loads `group` on permissions endpoint; includes group data in permission payload |
| `app/Http/Controllers/SystemAdmin/UserController.php` | Injected `RoleSyncService` + `UserPermissionService`; delegates `updateRole` to service; added `grantPermission`, `revokePermission`, `bulkUpdateRole` endpoints |
| `app/Http/Controllers/Auth/AuthController.php` | `formatUser()` now returns `direct_permissions` and `role_permissions` arrays alongside merged `permissions` |
| `app/Http/Resources/UserResource.php` | Added `direct_permissions` field (conditional on `directPermissions` relation load) |
| `app/Policies/TicketPolicy.php` | `create()` → `tickets.create`; `update()` → `tickets.update`; `delete()` → `tickets.delete` |
| `app/Policies/OfficePolicy.php` | `create()` → `offices.manage`; `update()` → `offices.manage`; `delete()` → `offices.manage`; `manageStaff()` → `offices.staff.manage` |
| `app/Policies/ServicePolicy.php` | `create()` → `services.manage`; `update()` → `services.manage`; `delete()` → `services.manage` |
| `app/Policies/UserPolicy.php` | `create()` → `users.manage`; `update()` → `users.manage`; `delete()` → `users.manage` |
| `database/seeders/RolePermissionSeeder.php` | Seeded 9 permission groups; added `tickets.delete` permission; assigned `permission_group_id` to all permissions; added `tickets.delete` dependency (`tickets.view`) |
| `app/Providers/AppServiceProvider.php` | Registered `RolePolicy` for `Role` model |
| `routes/api.php` | Added `POST /admin/users/{user}/permissions`, `DELETE /admin/users/{user}/permissions/{slug}`, `POST /admin/users/bulk-role` |

---

## APIs Modified

### New Endpoints

| Method | Route | Permission | Description |
|--------|-------|------------|-------------|
| `POST` | `/api/admin/users/{user}/permissions` | `roles.manage` | Grant a direct permission to a user (auto-resolves dependencies) |
| `DELETE` | `/api/admin/users/{user}/permissions/{slug}` | `roles.manage` | Revoke a direct permission from a user (validates dependency integrity) |
| `POST` | `/api/admin/users/bulk-role` | `roles.manage` | Bulk-assign a role to multiple users |

### Modified Endpoints

| Endpoint | Change |
|----------|--------|
| `GET /api/admin/roles/permissions` | Now includes `group` object in each permission response |
| `PUT /api/admin/roles/{role}` | Now uses `UpdateRoleRequest` form request; delegates to `RoleService` |
| `PUT /api/admin/users/{user}/role` | Now uses `UpdateUserRoleRequest` form request; delegates to `RoleSyncService` |
| `GET /api/auth/me` | Response now includes `direct_permissions[]` and `role_permissions[]` |

### API Response Shape Changes

**Auth response (`/api/auth/me`, `/api/auth/token`):**
```json
{
  "user": {
    "permissions": ["tickets.view", "tickets.create", ...],
    "direct_permissions": ["reports.export"],
    "role_permissions": ["tickets.view", "tickets.create", ...]
  }
}
```

**Permissions endpoint (`/api/admin/roles/permissions`):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "View Tickets",
      "slug": "tickets.view",
      "description": "...",
      "group": {
        "id": 1,
        "key": "tickets",
        "name": "Tickets",
        "sort_order": 1
      }
    }
  ]
}
```

---

## Validation Rules

### UpdateRoleRequest
```php
'name' => ['required', 'string', 'max:255'],
'description' => ['nullable', 'string', 'max:1000'],
'permissions' => ['nullable', 'array'],
'permissions.*' => ['string', 'exists:permissions,name'],
```

### UpdateUserRoleRequest
```php
'role' => ['required', 'string', 'exists:roles,name'],
```

### GrantPermissionRequest
```php
'permission' => ['required', 'string', 'exists:permissions,name'],
```

### RevokePermissionRequest
```php
'permission' => ['required', 'string', 'exists:permissions,name'],
```

### BulkUpdateUserRoleRequest
```php
'user_ids' => ['required', 'array', 'min:1', 'max:500'],
'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
'role' => ['required', 'string', 'exists:roles,name'],
```

### PermissionDependencyModel (saving event)
- Self-dependency prevention: `permission_id !== depends_on_id`
- Circular dependency prevention: DFS cycle detection before insert

---

## Dependency Rules Implemented

### Existing Dependencies (preserved)
All 31 original dependency rules from the seeder remain intact, including:
- 11 tickets.* → tickets.view
- 8 offices.* (including dual-prerequisite chains)
- 2 services.* → services.view
- 2 users/roles.* → view permission
- 5 reports.* → reports.view
- 2 evaluations.* (including cross-domain evaluations.submit → tickets.evaluate)
- 1 arta.manage → arta.view
- 1 notifications.manage → notifications.view
- 1 profile.manage → profile.view
- 1 faq.manage → faq.view

### New Dependency Added
| Permission | Depends On | Reason |
|-----------|-----------|--------|
| `tickets.delete` | `tickets.view` | Consistent with other ticket sub-permissions |

### Dependency Enforcement Points

| Point | Mechanism | File |
|-------|-----------|------|
| Role permission update | `RoleService::updatePermissions()` → `PermissionDependencyService::resolveDependencies()` (auto-add) + `validateDependencies()` (safety check) | `RoleService.php` |
| Per-user permission grant | `UserPermissionService::grantPermission()` → `resolveDependencies()` (auto-add missing prereqs) | `UserPermissionService.php` |
| Per-user permission revoke | `UserPermissionService::revokePermission()` → `validateDependencies()` (rejects if any remaining direct perms break) | `UserPermissionService.php` |
| Dependency creation | `PermissionDependency::saving` event → `wouldCreateCycle()` DFS check | `PermissionDependency.php` |
| Frontend role management | `RoleManagement.vue` + `spotieRoles.js` store (unchanged) | Frontend |

---

## Migrations

No new migrations were required for this phase. All database schema changes were already in place:
- `2026_07_09_000002_create_permission_dependencies_table.php` (existed)
- `2026_07_09_000003_create_permission_groups_table.php` (existed)

The seeder update populates the `permission_groups` table and links permissions to groups via `permission_group_id`.

---

## Rollback Notes

### Phase 0 (Safety Net)
- Remove `UserObserver` registration from `User.php` `booted()` method
- Remove `RoleSyncService` usage from `GoogleAuthService`, `DemoAuthService`, `AdminUserController`
- Revert to inline role sync logic in those files
- Delete `app/Domain/Auth/Services/RoleSyncService.php`
- Delete `app/Domain/Auth/Observers/UserObserver.php`
- Delete `app/Domain/Auth/Services/PermissionDependencyService.php`
- Delete `app/Console/Commands/SyncRolesCommand.php`
- Remove `booted()` method from `PermissionDependency.php`

### Phase 1 (Policy Corrections)
- Revert policy permission slugs:
  - `TicketPolicy`: `update()` → `tickets.view`, `delete()` → `false`
  - `OfficePolicy`: `create/update/delete()` → `offices.view`, `manageStaff()` → `offices.view`
  - `ServicePolicy`: `create/update/delete()` → `services.view`
  - `UserPolicy`: `create/update/delete()` → `users.view`

### Phase 2 (Audit Trail)
- Remove audit logging from `RoleService::logAuditAndNotify()`
- Remove notification creation from `RoleService::logAuditAndNotify()`

### Phase 3 (Permission Groups)
- Remove group seeding from `RolePermissionSeeder.php`
- Remove `permission_group_id` assignment from seeder
- Remove `with('group')` eager load from `RoleController::permissions()`
- Remove group data from `RoleController::permissionPayload()`
- Frontend falls back to prefix-based grouping

### Phase 6 (Individual Permission Overrides)
- Remove `grantPermission()`, `revokePermission()`, `bulkUpdateRole()` from `AdminUserController`
- Remove new routes from `api.php`
- Remove Form Request classes from `app/Http/Requests/SystemAdmin/`
- Remove `direct_permissions` / `role_permissions` from `AuthController::formatUser()`
- Remove `direct_permissions` from `UserResource`
- Delete `app/Domain/Auth/Services/UserPermissionService.php`

### Phase 7 (Polish)
- Remove `tickets.delete` permission from seeder
- Revert `TicketPolicy::delete()` to `false`
- Delete `app/Policies/RolePolicy.php`
- Remove `RolePolicy` registration from `AppServiceProvider`

---

## Deployment Considerations

1. **Run seeder after migration**: `php artisan db:seed --class=RolePermissionSeeder` to populate `permission_groups` and link permissions to groups.

2. **Audit existing role assignments**: Run `php artisan rbac:sync-roles` after deployment to verify no drift exists between the `role` column and Spatie.

3. **Test policy changes**: The policy corrections (Phase 1) are the highest-risk changes. Verify:
   - `office_admin` can still manage offices they're assigned to (via `canManageOffice()`)
   - `service_staff` cannot update offices or services
   - `system_admin` bypasses all checks via `Gate::before`

4. **Clear permission cache**: `php artisan cache:clear` or `php artisan permission:cache-reset` after deployment.

5. **Frontend compatibility**: The new `direct_permissions` and `role_permissions` fields in the auth response are additive. Existing frontend code using `permissions` (merged set) continues to work unchanged.

---

## Risk Assessment

| Change | Risk | Mitigation |
|--------|------|------------|
| Policy permission corrections | **High** | Must verify all routes have compensating middleware; test all CRUD operations per role |
| UserObserver auto-sync | **Medium** | Observer uses `withoutSync()` wrapper in seeders; only fires on `role` column change |
| PermissionDependencyService extraction | **Low** | Pure refactor — same logic, different location |
| tickets.delete permission | **Low** | Additive — no existing code grants this permission |
| Permission Groups seeding | **Low** | Additive — existing prefix-based grouping remains as fallback |
| Per-user permission overrides | **Medium** | New functionality — must verify frontend handles `direct_permissions` correctly |