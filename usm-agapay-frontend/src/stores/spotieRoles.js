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
        const validSlugs = [
          "client",
          "service_staff",
          "office_admin",
          "system_admin",
        ];
        
        this.roles = response.data.data
          .filter((r) => validSlugs.includes(r.slug))
          .map((r) => {
            if (r.slug === "office_admin") {
              return { ...r, name: "Office Administrator" };
            }
            return r;
          })
          .sort((a, b) => validSlugs.indexOf(a.slug) - validSlugs.indexOf(b.slug));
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
     */
    getDirectDependencies(permissionSlug) {
      return this.dependencies
        .filter((d) => d.permission === permissionSlug)
        .map((d) => d.depends_on);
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
  },
});
