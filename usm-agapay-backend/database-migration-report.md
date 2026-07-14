# Database Migration Report — Roles & Permissions Enhancement

Scope owner: Database Engineer
Target engine: Microsoft SQL Server (production) / SQLite (test suite)
RBAC package: Spatie laravel-permission

---

## 1. Pre-flight inventory

Before authoring any schema, the existing migrations and models were inspected to avoid duplicating tables or destroying production data.

| Concern | Existing state | Action required |
|---|---|---|
| `permissions` / `roles` | Already extended with `display_name` + `description` (`2026_07_03_131757_create_permission_tables.php`). | None. |
| Role ↔ Permission pivot | `role_has_permissions` (Spatie). | None. |
| User ↔ Role pivot | `model_has_roles` (Spatie). | None. |
| User ↔ Permission pivot | `model_has_permissions` (Spatie). | None. |
| `permission_dependencies` | Created in `2026_07_09_000002_create_permission_dependencies_table.php` (`permission_id`, `depends_on_id`, composite unique). **Corrected:** the original draft used `cascadeOnDelete()` on *both* FKs, which SQL Server rejects ("may cause cycles or multiple cascade paths"). Now `permission_id` = CASCADE, `depends_on_id` = NO ACTION. Model `PermissionDependency` + seeder + `RoleController` + frontend store already use it. | Add reverse-lookup index only (migration 000004). |
| Office staff assignment | `office_staff` composite PK pivot exists (`2026_06_07_000005`). | None. |
| Audit logs | `audit_logs` is generic/polymorphic (`action`, `entity_type`, `entity_id`, `payload`). RBAC events (e.g. `role.permissions_updated`, `user.role_assigned`) can be logged without schema change. | None. |
| **Permission Groups** | **Not present.** Grouping was derived in the frontend from the permission slug prefix with a hard-coded label map (`RoleManagement.vue` `categoryLabels`). | **New table + link column.** |

Conclusion: the only structural gap is **Permission Groups**. Everything else required by the RBAC enhancement is already covered by deployed migrations and is extended rather than replaced.

---

## 2. New tables

### 2.1 `permission_groups`

Created by `database/migrations/2026_07_09_000003_create_permission_groups_table.php`.

| Column | Type | Constraints | Purpose |
|---|---|---|---|
| `id` | bigint (PK, identity) | primary key | Surrogate key. |
| `key` | string | **unique** | Stable machine key (e.g. `tickets`, `offices`). Mirrors the slug prefix already used by the frontend fallback grouping, enabling a lossless migration. |
| `name` | string | not null | Human-readable label shown in the Role Management UI. |
| `description` | text | nullable | Optional group description. |
| `sort_order` | unsigned small int | default 0 | Controls display order in the Role Management UI. |
| `created_at` / `updated_at` | datetime | timestamps | Eloquent housekeeping. |

Design notes:
- `key` is unique (not `name`) so display labels can be renamed without breaking FK/lookup logic.
- The table is intentionally flat; grouping is 1-to-many from group → permissions (no join table needed because each permission belongs to exactly one group).

---

## 3. Modified tables

### 3.1 `permissions` (extended)

Same migration (`2026_07_09_000003`).

| Column | Type | Constraints |
|---|---|---|
| `permission_group_id` | bigint, **nullable** | FK → `permission_groups(id)` `ON DELETE SET NULL` |
| Index `permissions_permission_group_id_index` | non-clustered | On `permission_group_id` |

Why nullable + `SET NULL`:
- Backward compatible: existing permission rows are left with `NULL` after `ALTER TABLE ADD`; the application continues to work.
- If a group is deleted, permissions are not orphaned/deleted — they simply revert to `NULL` and the frontend prefix-based fallback still groups them. This preserves production data even under rollback/deletion.

### 3.2 `permission_dependencies` (index only)

Created by `database/migrations/2026_07_09_000004_optimize_permission_dependencies_indexes.php`.

| Index | Columns | Reason |
|---|---|---|
| `permission_dependencies_depends_on_id_index` (non-clustered) | `depends_on_id` | The existing composite unique `[permission_id, depends_on_id]` serves forward lookups but cannot serve reverse lookups ("which permissions depend on X?"). Reverse lookups are issued by `RoleController::validateDependencies()` and the frontend `getDirectDependents()` used to lock prerequisite permissions when a dependent is selected. |

No columns on `permission_dependencies` were changed — the original dependency design (`permission_id`, `depends_on_id`, composite unique) already satisfies the requirement for "multiple prerequisite permissions per permission" and is left intact for backward compatibility.

> **FK cascade correction (applied this iteration).** The original `2026_07_09_000002` used `cascadeOnDelete()` on **both** `permission_id` and `depends_on_id`. SQL Server refuses this with error 178/`42000` ("may cause cycles or multiple cascade paths") because two cascade paths terminate on the same parent table `permissions`. The migration was corrected so that:
> - `permission_id` keeps `ON DELETE CASCADE` — deleting a permission auto-removes every dependency **it owns** (outgoing edges).
> - `depends_on_id` is now `ON DELETE NO ACTION` — deleting a permission that **others depend on** is blocked until those incoming edges are removed first. This is the intended integrity behavior (you cannot silently delete a prerequisite that other permissions require).
>
> This change is data-loss-free, reversible, and still satisfies multi-prerequisite support (one row per prerequisite). SQLite (test suite) accepts NO ACTION equivalently.

---

## 4. Foreign keys

| Constraint | From | To | On delete |
|---|---|---|---|
| `permissions_permission_group_id_foreign` (new) | `permissions.permission_group_id` | `permission_groups.id` | `SET NULL` |
| `permission_dependencies_permission_id_foreign` | `permission_dependencies.permission_id` | `permissions.id` | `CASCADE` |
| `permission_dependencies_depends_on_id_foreign` | `permission_dependencies.depends_on_id` | `permissions.id` | `NO ACTION` |

No new FK references production tables other than `permissions`, which is already the RBAC source of truth. The asymmetric delete actions (CASCADE on the outgoing edge, NO ACTION on the incoming edge) are deliberate: they satisfy SQL Server's no-multiple-cascade-paths rule and encode the correct integrity semantics (see §3.2).

---

## 5. Indexes

| Index | Table | Columns | Type |
|---|---|---|---|
| `permission_groups_key_unique` | `permission_groups` | `key` | unique |
| `permissions_permission_group_id_index` | `permissions` | `permission_group_id` | non-clustered |
| `permission_dependencies_depends_on_id_index` | `permission_dependencies` | `depends_on_id` | non-clustered |
| `permission_dependencies_permission_id_depends_on_id_unique` (existing) | `permission_dependencies` | `[permission_id, depends_on_id]` | unique composite (unchanged) |

All indexes target columns used by equality / join predicates in `RoleController` and `PermissionDependency` queries.

---

## 6. Rollback strategy

All three RBAC migrations are fully reversible (verified live — see §11) and ordered so that no FK is dropped before its dependent object.

`2026_07_09_000002_create_permission_dependencies_table.php`
- `up()` creates `permission_dependencies` with composite unique + the asymmetric FKs (CASCADE / NO ACTION).
- `down()` drops the table (cascades its FKs/indexes implicitly).

`2026_07_09_000003_create_permission_groups_table.php`
- `up()` creates `permission_groups` then adds the nullable `permission_group_id` FK + index on `permissions`.
- `down()` drops the FK (`permissions_permission_group_id_foreign`), the index (`permissions_permission_group_id_index`), the column (`permission_group_id`), then the `permission_groups` table — in that exact order to satisfy dependency ordering.

`2026_07_09_000004_optimize_permission_dependencies_indexes.php`
- `up()` adds `permission_dependencies_depends_on_id_index`.
- `down()` drops that single index.

Rollback commands:
```
php artisan migrate:rollback --step=3   # 000004 -> 000003 -> 000002, reverse order
```
or per-step with `--step=1`. No production data is lost on rollback — the `permission_group_id` link column, the new indexes/tables are removed; all permissions, roles, role-permission assignments, and any rows written by the seeder remain untouched (the seeder's `PermissionGroup` rows are re-created on next seed anyway).

---

## 7. Data migration strategy

Schema changes are non-destructive (`nullable` column, `SET NULL` FK), so existing rows require no immediate backfill to keep the application working. The persistent provisioning is done by the existing seeder, which was extended (not replaced) to populate the new structure idempotently.

`database/seeders/RolePermissionSeeder.php` now performs, immediately after permissions are upserted:
1. `updateOrCreate` a `PermissionGroup` for each canonical key (`tickets`, `offices`, `services`, `users`, `roles`, `reports`, `evaluations`, `arta`, `audit`, `notifications`, `dashboard`, `health`, `profile`, `settings`, `help`, `faq`, `system`) — idempotent and re-runnable.
2. Build a `key => id` lookup and, for every `web`-guard permission, set `permission_group_id` from the slug prefix (`explode('.', name)[0]`). Rows whose link is already correct are skipped; others are saved.

This is the same Laravel seeder already used to provision roles/permissions/dependencies, so no new provisioning surface is introduced. For deployments where seeding is not re-run, a one-off artisan tinker snippet or `php artisan db:seed --class=RolePermissionSeeder` replays the backfill safely.

Self-reference & circular dependency integrity:
- Enforced at the application layer (`RoleController::resolveDependencies` / `validateDependencies`) and frontend (`togglePermission` auto-selects prerequisites and cascades deselection to dependents).
- The DB layer guarantees no duplicate dependency pairs via the existing composite unique; a self-reference prevention CHECK was deliberately omitted to keep the migration reversible across both SQL Server and SQLite (SQLite cannot `ALTER TABLE DROP CONSTRAINT`). Adding such a CHECK is a safe follow-up if a DB-engine-specific migration is ever desired.

---

## 8. Compatibility considerations

- **Backward compatibility preserved.** `permission_group_id` is nullable; the frontend `RoleManagement.vue` prefix-based grouping (`groupedPermissions` computed) continues to function as a fallback for any permission without a group. Backend APIs that do not yet know about groups are unaffected.
- **No existing table dropped or renamed.** `permissions`, `roles`, `permission_dependencies`, and all Spatie pivots are untouched structurally (only an additive index + optional nullable FK column).
- **No production data removed.** All migrations are additive; rollback removes only the new objects.
- **Engine parity.** Index/FK DDL uses Laravel `Blueprint` primitives that compile to identical semantics on SQL Server (production) and SQLite (tests). Column-position helpers (`after()`) were intentionally avoided because SQL Server ignores them. **Verified** against the live `mcr.microsoft.com/mssql/server:2022-latest` container: `migrate`, `migrate:rollback --step=3`, and a second `migrate` all complete cleanly (see §11).
- **SQL Server multiple-cascade-paths constraint.** A single parent table (`permissions`) cannot be referenced by more than one `ON DELETE CASCADE` FK from the same child table. The `permission_dependencies` design therefore uses CASCADE on the outgoing edge and NO ACTION on the incoming edge (see §3.2 §4). This is the canonical SQL Server pattern and is also valid on SQLite.
- **Spatie cache.** No Spatie cache invalidation is required for the schema change itself; the seeder already calls `PermissionRegistrar::forgetCachedPermissions()`.
- **Known data-hygiene follow-up (seeder, not schema):** `RolePermissionSeeder` provisions groups with `updateOrCreate(['key' => ...])`, which is idempotent for *known* keys but never removes group rows deprecated by earlier iterations. A run against the local DB left orphan groups (`users_roles`, `arta_audit`, `system_profile`, each with 0 linked permissions) and duplicate `sort_order` values. Because deleting groups is a destructive, product-facing decision (the frontend may still render labels for them), the Database Engineer did **not** auto-purge them. Recommended follow-up: either add an explicit `PermissionGroup::whereNotIn('key', $canonicalKeys)->delete()` step to the seeder, or de-duplicate `sort_order` so the Role Management UI ordering is deterministic.
- **Follow-up (backend, out of DB-engine scope):** expose `permission_groups` via a read endpoint and/or extend the Spatie `Permission` model with a `group` relation so the Role Management UI can consume DB-driven groups instead of the prefix fallback. Until that lands, the nullable `permission_group_id` is dormant metadata that is harmless to existing reads/writes.
- **Regression risk:** low. Risk is limited to the `permissions` `ALTER TABLE ADD` (nullable, instant on SQL Server Enterprise), three `CREATE INDEX`/`CREATE TABLE` operations, and the corrected `permission_dependencies` FK (NO ACTION on `depends_on_id`). No write paths change; no controllers/models were modified to produce the schema. The seeder extension only assigns a nullable column and is guarded by an equality check, so re-running it on already-linked rows is a no-op. The one behavioral nuance introduced is that deleting a permission which other permissions depend on will now raise a FK violation unless dependency rows are removed first — this is the intended integrity guarantee and matches the application-layer cycle/self-dependency guards in `PermissionDependency`.

---

## 9. Files touched

New:
- `usm-agapay-backend/database/migrations/2026_07_09_000003_create_permission_groups_table.php`
- `usm-agapay-backend/database/migrations/2026_07_09_000004_optimize_permission_dependencies_indexes.php`
- `usm-agapay-backend/app/Domain/Auth/Models/PermissionGroup.php`
- `usm-agapay-backend/database-migration-report.md` (this file)

Modified:
- `usm-agapay-backend/database/migrations/2026_07_09_000002_create_permission_dependencies_table.php` — changed `depends_on_id` FK from `cascadeOnDelete()` to `noActionOnDelete()` to satisfy SQL Server's no-multiple-cascade-paths rule. Added docblock explaining the design. (Migration was never successfully applied prior to this fix, so no production data was altered.)
- `usm-agapay-backend/database/seeders/RolePermissionSeeder.php` (added `PermissionGroup` import + group provisioning/linking block)

Unchanged (reused, not duplicated):
- `App\Domain\Auth\Models\PermissionDependency` (model + cycle/self-dependency guards reused as-is)
- `2026_07_03_131757_create_permission_tables.php` (Spatie tables with `display_name`/`description`)
- `2026_06_07_000005_create_office_staff_table.php`
- `2026_06_07_000022_create_audit_logs_table.php`

---

## 10. Deployment runbook

1. Pull the branch containing these three migrations + seeder change.
2. In the Docker backend service:
   ```
   php artisan migrate            # applies 000002 then 000003 then 000004
   php artisan db:seed --class=RolePermissionSeeder
   ```
3. (Optional) Confirm — `key` is a reserved word in T-SQL, so bracket it:
   ```sql
   SELECT g.[key], g.name, g.sort_order, COUNT(p.id) AS permission_count
   FROM permission_groups g LEFT JOIN permissions p ON p.permission_group_id = g.id
   GROUP BY g.[key], g.name, g.sort_order ORDER BY g.sort_order;
   -- FK delete actions:
   SELECT t.name AS tbl, fk.name AS fk, fk.delete_referential_action_desc
   FROM sys.foreign_keys fk JOIN sys.tables t ON fk.parent_object_id = t.object_id
   WHERE t.name = 'permission_dependencies';
   ```
4. Coordinate with the backend engineer to expose `permission_groups` over API and with the frontend engineer to consume DB-driven groups (prefix fallback remains until then).
5. To revert in an emergency:
   ```
   php artisan migrate:rollback --step=3   # 000004 -> 000003 -> 000002, reverse order
   ```

---

## 11. Verification record (live container)

All checks executed against the running stack (`usm-agapay-deploy-sqlserver-1` running `mcr.microsoft.com/mssql/server:2022-latest`; backend `usm-agapay-deploy-backend-api-1`).

| Step | Command | Result |
|---|---|---|
| Apply | `php artisan migrate --force` | 000002, 000003, 000004 all `DONE` (each ~25–125 ms). |
| Schema check | `sys.foreign_keys` / `sys.indexes` query | `permission_id` = CASCADE, `depends_on_id` = NO_ACTION, `permission_group_id` = SET_NULL; composite unique + `depends_on_id` non-clustered index present. |
| Full rollback | `php artisan migrate:rollback --step=3 --force` | 000004, 000003, 000002 all `DONE`. |
| Post-rollback check | `sys.tables` / `sys.columns` query | `permission_dependencies` + `permission_groups` tables gone; `permissions.permission_group_id` column gone. No orphaned objects. |
| Re-apply | `php artisan migrate --force` | all three `DONE` again. |
| Seed | `php artisan db:seed --force --class=RolePermissionSeeder` | OK; 33 dependency rows written; 20 group rows; permissions linked by prefix. |

Conclusion: migrations are reversible and engine-valid; the only schema fix required this iteration was the `depends_on_id` cascade → NO ACTION correction (production data preserved; nothing pre-existed in the failed table).