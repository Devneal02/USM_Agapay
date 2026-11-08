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
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto rounded-full transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          v-can="'office.services.create'"
          :disabled="!resolvedOfficeId"
          @click="openForm(null)"
        >
          <Plus :size="14" class="sm:size-[15px]" />
          <span>Add Service</span>
        </button>
      </template>
    </AppPageHeader>

    <OfficeAssignmentNotice />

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
    <div v-else class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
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
              <p class="font-medium text-foreground">{{ svc.name }}</p>
              <p class="mt-0.5 text-xs text-muted-foreground line-clamp-1">
                {{ svc.description || "No description" }}
              </p>
              <div class="flex flex-wrap gap-1.5 mt-1 md:hidden">
                <StatusBadge type="arta" :status="svc.arta_classification" />
                <StatusBadge type="priority" :status="svc.priority_level" />
              </div>
            </td>
            <td class="hidden px-4 py-3 md:table-cell">
              <StatusBadge type="arta" :status="svc.arta_classification" />
            </td>
            <td class="hidden px-4 py-3 sm:table-cell">
              <StatusBadge type="priority" :status="svc.priority_level" />
            </td>
            <td class="hidden px-4 py-3 sm:table-cell text-muted-foreground">
              {{ formatDate(svc.created_at) }}
            </td>

            <td class="px-4 py-3 text-right">
              <TableActionMenu v-slot="{ close }">
                <button type="button" v-can="'office.services.edit'" @click="openStatusModal(svc); close()">
                  <ToggleLeft :size="14" />
                  Change Status
                </button>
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
      :office-id="resolvedOfficeId"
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

    <StatusToggleModal
      v-model:is-open="statusModalOpen"
      v-model:status="statusModalValue"
      :saving="statusSaving"
      @save="saveStatus"
    />
  </div>
</template>



<script setup>
import OfficeAssignmentNotice from "@/components/OfficeAssignmentNotice.vue";
import { computed, onMounted, ref, watch } from "vue";
import {
  AlertCircle,
  Loader2,
  Pencil,
  Trash2,
  Plus,
  Settings,
  ToggleLeft
} from "lucide-vue-next";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import ServiceFormModal from "./components/ServiceFormModal.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import TableActionMenu from "@/components/TableActionMenu.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import StatusToggleModal from "@/components/StatusToggleModal.vue";
import { apiErrorMessage, formatDate } from "@/utils/format";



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

const resolvedOfficeId = computed(() => Number(auth.user?.offices?.[0]?.id) || null);

let loadSequence = 0;
async function fetchServices() {
  const requestId = ++loadSequence;
  services.value = [];
  errorMessage.value = "";
  if (!resolvedOfficeId.value) {
    isLoading.value = false;
    return;
  }

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const { data } = await api.get("/services", {
      params: { office_id: resolvedOfficeId.value, manage: true, per_page: 100 },
    });
    if (requestId !== loadSequence) return;
    services.value = Array.isArray(data.data) ? data.data : [];
  } catch (error) {
    if (requestId !== loadSequence) return;
    errorMessage.value =
      error.response?.data?.message || "Failed to load services.";
  } finally {
    if (requestId === loadSequence) isLoading.value = false;
  }
}

onMounted(fetchServices);
watch(resolvedOfficeId, () => { isFormOpen.value = false; statusModalOpen.value = false; deleteModalOpen.value = false; fetchServices(); });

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
    fetchServices();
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

const statusModalOpen = ref(false);
const statusModalItem = ref(null);
const statusModalValue = ref(false);
const statusSaving = ref(false);

function openStatusModal(svc) {
  statusModalItem.value = svc;
  statusModalValue.value = !!svc.active;
  statusModalOpen.value = true;
}

async function saveStatus() {
  if (!statusModalItem.value) return;
  statusSaving.value = true;
  try {
    const svc = statusModalItem.value;
    await api.patch(`/services/${svc.id}`, { active: statusModalValue.value });
    svc.active = statusModalValue.value;
    ui.toastSuccess(`Service ${svc.active ? 'activated' : 'deactivated'} successfully`);
    statusModalOpen.value = false;
  } catch (error) {
    const msg = apiErrorMessage(error, "Failed to toggle service status.");
    errorMessage.value = msg;
    ui.toastError(msg);
  } finally {
    statusSaving.value = false;
  }
}
</script>
