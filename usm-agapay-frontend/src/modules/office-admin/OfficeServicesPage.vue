<template>
  <div class="space-y-5">
    <!-- Page Header -->
    <AppPageHeader
      title="Services"
      subtitle="Create and manage services offered by your office."
    >
      <template #actions>
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
          @click="openForm(null)"
        >
          <Plus :size="16" />
          Add Service
        </button>
      </template>
    </AppPageHeader>

    <!-- Loading -->
    <div
      v-if="isLoading && services.length === 0"
      class="flex justify-center rounded-lg border border-dashed border-border py-16"
    >
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>

    <!-- Empty -->
    <div
      v-else-if="services.length === 0"
      class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center"
    >
      <Settings :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">
        No services yet
      </h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">
        Create your first service to allow clients to submit requests to your
        office.
      </p>
    </div>

    <!-- Services Table -->
    <div v-else class="overflow-x-auto rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th
              class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground"
            >
              Service Name
            </th>
            <th
              class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell"
            >
              ARTA Classification
            </th>
            <th
              class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell"
            >
              Priority
            </th>
            <th
              class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell"
            >
              Date Created
            </th>
            <th
              class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground"
            >
              Status
            </th>
            <th
              class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground"
            >
              Actions
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr
            v-for="svc in services"
            :key="svc.id"
            class="transition-colors hover:bg-muted/20"
          >
            <td class="px-4 py-3">
              <p class="max-w-[18rem] truncate font-medium text-foreground">{{ svc.name }}</p>
              <p class="mt-0.5 text-xs text-muted-foreground line-clamp-1">
                {{ svc.description || "No description" }}
              </p>
              <div class="flex flex-wrap gap-1.5 mt-1 md:hidden">
                <span :class="artaBadgeClass(svc.arta_classification)">{{
                  artaLabel(svc.arta_classification)
                }}</span>
                <span :class="priorityBadgeClass(svc.priority_level)">{{
                  priorityLabel(svc.priority_level)
                }}</span>
              </div>
            </td>
            <td class="hidden px-4 py-3 md:table-cell">
              <span :class="artaBadgeClass(svc.arta_classification)">{{
                artaLabel(svc.arta_classification)
              }}</span>
            </td>
            <td class="hidden px-4 py-3 sm:table-cell">
              <span :class="priorityBadgeClass(svc.priority_level)">{{
                priorityLabel(svc.priority_level)
              }}</span>
            </td>
            <td class="hidden px-4 py-3 sm:table-cell text-muted-foreground">
              {{ formatDate(svc.created_at) }}
            </td>
            <td class="px-4 py-3 text-center">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium transition-colors"
                :class="
                  svc.active
                    ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-400'
                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400'
                "
                :disabled="toggling === svc.id"
                @click="toggleActive(svc)"
              >
                <Loader2
                  v-if="toggling === svc.id"
                  :size="12"
                  class="animate-spin"
                />
                <template v-else>
                  <span
                    class="h-1.5 w-1.5 rounded-full"
                    :class="svc.active ? 'bg-emerald-500' : 'bg-slate-400'"
                  />
                  {{ svc.active ? "Active" : "Inactive" }}
                </template>
              </button>
            </td>
            <td class="px-4 py-3 text-right">
              <TableActionMenu v-slot="{ close }">
                <button
                  type="button"
                  v-can="'office.services.edit'"
                  @click="
                    openForm(svc);
                    close();
                  "
                >
                  <Pencil :size="14" />
                  Edit
                </button>
                <button
                  type="button"
                  v-can="'office.services.delete'"
                  class="text-danger"
                  @click="
                    confirmDelete(svc);
                    close();
                  "
                >
                  <Trash2 :size="14" />
                  Delete
                </button>
              </TableActionMenu>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage"
      class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400"
      role="alert"
    >
      <AlertCircle :size="16" class="shrink-0" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Service Form Modal -->
    <ServiceFormModal
      v-if="isFormOpen"
      :service="editingService"
      :office-id="officeId"
      @close="isFormOpen = false"
      @saved="onSaved"
    />

    <!-- Delete Confirmation -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      title="Delete Service"
      confirm-label="Delete"
      cancel-label="Cancel"
      tone="destructive"
      @confirm="doDelete"
      @cancel="deleteModalOpen = false"
    >
      <template #description>
        Are you sure you want to delete
        <strong class="text-foreground">{{ serviceToDelete?.name }}</strong>?
        This action cannot be undone.
      </template>
    </AppConfirmDialog>
  </div>
</template>

<script>
// Module-level cache shared across page re-mounts (survives navigation,
// cleared on a full page reload). Keyed by office id.
const SERVICES_TTL = 60_000;
let servicesCacheData = [];
let servicesFetchedAt = 0;
let servicesCacheKey = '';
</script>

<script setup>
import { computed, onMounted, ref } from "vue";
import {
  AlertCircle,
  Loader2,
  Pencil,
  Trash2,
  Plus,
  Settings,
} from "lucide-vue-next";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import ServiceFormModal from "./components/ServiceFormModal.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import TableActionMenu from "@/components/TableActionMenu.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import { apiErrorMessage, priorityLabel, formatDate } from "@/utils/format";

const auth = useAuthStore();
const ui = useUiStore();

const services = ref([]);
const isLoading = ref(false);
const errorMessage = ref("");
const toggling = ref(null);

const isFormOpen = ref(false);
const editingService = ref(null);

const deleteModalOpen = ref(false);
const serviceToDelete = ref(null);

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);

async function fetchServices({ force = false } = {}) {
  if (!officeId.value) {
    errorMessage.value = "No office is attached to your account.";
    return;
  }

  if (
    !force &&
    officeId.value === servicesCacheKey &&
    Date.now() - servicesFetchedAt < SERVICES_TTL
  ) {
    services.value = servicesCacheData;
    return;
  }

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const { data } = await api.get("/services", {
      params: { office_id: officeId.value, per_page: 100 },
    });
    services.value = Array.isArray(data.data) ? data.data : [];
    servicesCacheData = services.value;
    servicesFetchedAt = Date.now();
    servicesCacheKey = officeId.value;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Failed to load services.";
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchServices);

function openForm(svc) {
  editingService.value = svc;
  isFormOpen.value = true;
}

function confirmDelete(svc) {
  serviceToDelete.value = svc;
  deleteModalOpen.value = true;
}

async function doDelete() {
  if (!serviceToDelete.value) return;
  try {
    await api.delete(`/services/${serviceToDelete.value.id}`);
    deleteModalOpen.value = false;
    ui.toastSuccess("Service deleted successfully");
    serviceToDelete.value = null;
    fetchServices({ force: true });
  } catch (err) {
    const msg = apiErrorMessage(err, "Failed to delete service.");
    errorMessage.value = msg;
    ui.toastError(msg);
  }
}

function onSaved() {
  isFormOpen.value = false;
  ui.toastSuccess("Service saved successfully");
  fetchServices({ force: true });
}

async function toggleActive(svc) {
  toggling.value = svc.id;
  try {
    await api.patch(`/services/${svc.id}`, { active: !svc.active });
    svc.active = !svc.active;
    ui.toastSuccess(`Service ${svc.active ? 'activated' : 'deactivated'} successfully`);
  } catch (error) {
    const msg = apiErrorMessage(error, "Failed to toggle service status.");
    errorMessage.value = msg;
    ui.toastError(msg);
  } finally {
    toggling.value = null;
  }
}

function artaLabel(classification) {
  return (
    {
      simple: "Simple",
      complex: "Complex",
      highly_technical: "Highly Technical",
    }[classification] ?? classification
  );
}

function artaBadgeClass(classification) {
  const artaConfig = {
    simple: "status-pill-emerald",
    complex: "status-pill-amber",
    highly_technical: "status-pill-red",
  };

  return `status-pill ${artaConfig[classification] || "status-pill-gray"}`;
}

function priorityBadgeClass(priority) {
  const priorityConfig = {
    low: "status-pill-blue",
    medium: "status-pill-gray",
    high: "status-pill-amber",
    critical: "status-pill-red",
  };

  return `status-pill ${priorityConfig[priority] || "status-pill-gray"}`;
}
</script>
