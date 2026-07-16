import { defineStore } from "pinia";
import { reactive, ref } from "vue";
import api from "@/services/api";
import { apiErrorMessage } from "@/utils/format";

export const useUsersStore = defineStore("users", () => {
  const items = ref([]);
  const loading = ref(false);
  const saving = ref(false);
  const error = ref(null);

  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
  });

  async function fetchUsers(params = {}) {
    loading.value = true;
    error.value = null;

    try {
      const { data } = await api.get("/users", { params });
      items.value = data.data ?? [];
      Object.assign(pagination, {
        current_page: data.current_page ?? 1,
        last_page: data.last_page ?? 1,
        per_page: data.per_page ?? items.value.length,
        total: data.total ?? items.value.length,
      });
      return items.value;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load users.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateUser(id, payload) {
    saving.value = true;
    error.value = null;

    try {
      const { data } = await api.patch(`/users/${id}`, payload);
      const user = data.data ?? data;
      const index = items.value.findIndex((item) => item.id === id);
      if (index !== -1) items.value[index] = user;
      return user;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to update user.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  async function changeUserStatus(id, payload) {
    saving.value = true;
    error.value = null;

    try {
      const { data } = await api.patch(`/admin/users/${id}/status`, payload);
      const user = data.data ?? data;
      const index = items.value.findIndex((item) => item.id === id);
      if (index !== -1) items.value[index] = user;
      return user;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to change user status.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  async function changeUserRole(id, payload) {
    saving.value = true;
    error.value = null;

    try {
      const { data } = await api.put(`/admin/users/${id}/role`, payload);
      const user = data.data ?? data;
      const index = items.value.findIndex((item) => item.id === id);
      if (index !== -1) items.value[index] = user;
      return user;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to change user role.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  async function createUser(payload) {
    saving.value = true;
    error.value = null;

    try {
      const { data } = await api.post("/admin/users", payload);
      const user = data.data ?? data;
      items.value.unshift(user);
      return user;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to create user.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  async function deleteUser(id) {
    saving.value = true;
    error.value = null;

    try {
      await api.delete(`/admin/users/${id}`);
      items.value = items.value.filter((item) => item.id !== id);
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to delete user.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  return {
    items,
    loading,
    saving,
    error,
    pagination,
    fetchUsers,
    updateUser,
    changeUserStatus,
    changeUserRole,
    createUser,
    deleteUser,
  };
});

