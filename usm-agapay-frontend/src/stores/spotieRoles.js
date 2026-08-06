import { defineStore } from "pinia";
import api from "@/services/api";

export const useSpotieRolesStore = defineStore("spotieRoles", {
  state: () => ({
    roles: [],
    permissions: [],
    dependencies: [],
    loading: false,
    error: null,
  }),
  actions: {
    async fetchRoles() {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.get("/admin/roles");
        const baseOrder = [
          "client",
          "service_staff",
          "office_admin",
          "system_admin",
        ];

        this.roles = response.data.data
          .map((r) => {
            if (r.slug === "office_admin") {
              return { ...r, name: "Office Administrator" };
            }
            return r;
          })
          .sort((a, b) => {
            const ia = baseOrder.indexOf(a.slug);
            const ib = baseOrder.indexOf(b.slug);
            if (ia !== -1 || ib !== -1) {
              if (ia === -1) return 1;
              if (ib === -1) return -1;
              return ia - ib;
            }
            return (a.name || "").localeCompare(b.name || "");
          });
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to fetch roles";
        console.error("Error fetching roles:", err);
      } finally {
        this.loading = false;
      }
    },

    async fetchPermissions() {
      try {
        const response = await api.get("/admin/roles/permissions");
        this.permissions = response.data.data.filter(
          (p) => p.slug.includes(".") || p.slug.startsWith("access_"),
        );
      } catch (err) {
        console.error("Error fetching permissions:", err);
      }
    },

    async fetchDependencies() {
      try {
        const response = await api.get("/admin/roles/dependencies");
        this.dependencies = response.data.data;
      } catch (err) {
        console.error("Error fetching dependencies:", err);
      }
    },

    /**
     * Returns the slugs that `permissionSlug` depends on (direct prerequisites).
     * For AND dependencies (type='required'): always returns all prerequisites.
     * For OR dependencies (type='any', shared group_key): returns all options
     *   in the group, annotated with `satisfied` if any are already selected.
     */
    getDirectDependencies(permissionSlug) {
      const deps = this.dependencies.filter((d) => d.permission === permissionSlug);
      return deps.map((d) => d.depends_on);
    },

    /**
     * Returns the slugs that depend on `permissionSlug` (direct dependents).
     */
    getDirectDependents(permissionSlug) {
      return this.dependencies
        .filter((d) => d.depends_on === permissionSlug)
        .map((d) => d.permission);
    },

    /**
     * Recursively collect all transitive prerequisites for a permission slug.
     * OR groups: if any member of the group is already resolved, skip the rest.
     */
    getAllDependencies(permissionSlug, visited = new Set()) {
      if (visited.has(permissionSlug)) return [];
      visited.add(permissionSlug);
      const direct = this.getDirectDependencies(permissionSlug);
      const all = [...direct];
      for (const dep of direct) {
        all.push(...this.getAllDependencies(dep, visited));
      }
      return [...new Set(all)];
    },

    /**
     * Recursively collect all transitive dependents for a permission slug.
     */
    getAllDependents(permissionSlug, visited = new Set()) {
      if (visited.has(permissionSlug)) return [];
      visited.add(permissionSlug);
      const direct = this.getDirectDependents(permissionSlug);
      const all = [...direct];
      for (const dep of direct) {
        all.push(...this.getAllDependents(dep, visited));
      }
      return [...new Set(all)];
    },

    /**
     * Returns all dependencies for a permission, each annotated with:
     *   - type: 'required' | 'any'
     *   - group_key: string | null
     *   - options: array of all slugs in this dependency edge's OR group (if any)
     */
    getDependencyDetails(permissionSlug) {
      return this.dependencies
        .filter((d) => d.permission === permissionSlug)
        .map((d) => ({
          depends_on: d.depends_on,
          type: d.type || 'required',
          group_key: d.group_key || null,
        }));
    },

    /**
     * For an OR group (shared group_key), return all option slugs.
     * Returns null if the permission has no OR-group dependency.
     */
    getOrGroupOptions(permissionSlug, groupKey) {
      return this.dependencies
        .filter(
          (d) =>
            d.permission === permissionSlug &&
            d.type === 'any' &&
            d.group_key === groupKey,
        )
        .map((d) => d.depends_on);
    },

    /**
     * Check if a permission's OR-group dependencies are satisfied.
     * Returns { satisfied: boolean, groupKey: string, options: string[] }[]
     */
    getOrGroupStatus(permissionSlug, selectedPermissions) {
      const details = this.getDependencyDetails(permissionSlug);
      const orGroups = {};

      for (const dep of details) {
        if (dep.type === 'any' && dep.group_key) {
          if (!orGroups[dep.group_key]) {
            orGroups[dep.group_key] = { groupKey: dep.group_key, options: [] };
          }
          orGroups[dep.group_key].options.push(dep.depends_on);
        }
      }

      return Object.values(orGroups).map((group) => ({
        ...group,
        satisfied: group.options.some((opt) =>
          selectedPermissions.includes(opt),
        ),
      }));
    },

    async updateRole(roleId, data) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.put(`/admin/roles/${roleId}`, data);

        // Update local state
        const index = this.roles.findIndex((r) => r.id === roleId);
        if (index !== -1) {
          this.roles[index] = response.data.data;
        }

        return response.data.data;
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to update role";
        console.error("Error updating role:", err);
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async createRole(data) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post("/admin/roles", data);
        await this.fetchRoles();
        return response.data.data;
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to create role";
        console.error("Error creating role:", err);
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async cloneRole(roleId) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post(`/admin/roles/${roleId}/clone`);
        await this.fetchRoles();
        return response.data.data;
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to clone role";
        console.error("Error cloning role:", err);
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async restoreDefaults(roleId) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post(`/admin/roles/${roleId}/restore-defaults`);

        // Update local state
        const index = this.roles.findIndex((r) => r.id === roleId);
        if (index !== -1) {
          this.roles[index] = response.data.data;
        }

        return response.data.data;
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to restore defaults";
        console.error("Error restoring defaults:", err);
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async deleteRole(roleId) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.delete(`/admin/roles/${roleId}`);
        await this.fetchRoles();
        return response.data;
      } catch (err) {
        this.error = err.response?.data?.message || "Failed to delete role";
        console.error("Error deleting role:", err);
        throw err;
      } finally {
        this.loading = false;
      }
    },
  },
});
