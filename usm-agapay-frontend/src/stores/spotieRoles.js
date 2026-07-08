import { defineStore } from 'pinia';
import api from '@/services/api';

export const useSpotieRolesStore = defineStore('spotieRoles', {
  state: () => ({
    roles: [],
    permissions: [],
    loading: false,
    error: null,
  }),
  actions: {
    async fetchRoles() {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.get('/admin/roles');
        const validSlugs = ['system_admin', 'office_admin', 'service_staff', 'client'];
        this.roles = response.data.data.filter(r => validSlugs.includes(r.slug));
      } catch (err) {
        this.error = err.response?.data?.message || 'Failed to fetch roles';
        console.error('Error fetching roles:', err);
      } finally {
        this.loading = false;
      }
    },
    
    async fetchPermissions() {
      try {
        const response = await api.get('/admin/roles/permissions');
        this.permissions = response.data.data.filter(p => p.slug.includes('.') || p.slug.startsWith('access_'));
      } catch (err) {
        console.error('Error fetching permissions:', err);
      }
    },

    async updateRole(roleId, data) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.put(`/admin/roles/${roleId}`, data);
        
        // Update local state
        const index = this.roles.findIndex(r => r.id === roleId);
        if (index !== -1) {
          this.roles[index] = response.data.data;
        }
        
        return response.data.data;
      } catch (err) {
        this.error = err.response?.data?.message || 'Failed to update role';
        console.error('Error updating role:', err);
        throw err;
      } finally {
        this.loading = false;
      }
    }
  }
});
