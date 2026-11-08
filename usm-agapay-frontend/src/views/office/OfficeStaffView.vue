<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('office.staff.kicker')"
      :title="pageTitle"
      :subtitle="pageSubtitle"
      show-back
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
          :disabled="loading"
          :aria-label="t('common.refresh')"
          :title="t('common.refresh')"
          @click="loadStaff()"
        >
          <RefreshCcw
            :size="14"
            class="sm:size-[15px]"
            aria-hidden="true"
            :class="loading ? 'animate-spin' : ''"
          />
          <span class="hidden sm:inline ml-1 sm:ml-1.5">{{ t("common.refresh") }}</span>
        </button>
        <button
          v-can="'office.staff.add'"
          type="button"
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="!resolvedOfficeId"
          @click="openAddStaff"
        >
          <UserPlus :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span>{{ t('office.staff.addStaff') }}</span>
        </button>
      </template>
    </AppPageHeader>

    <OfficeAssignmentNotice />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>



    <!-- Loading -->
    <div
      v-if="loading && staffItems.length === 0"
      class="flex justify-center rounded-lg border border-dashed border-border py-16"
    >
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>

    <!-- Empty -->
    <div
      v-else-if="staffItems.length === 0"
      class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center"
    >
      <Users :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">
        {{ t("office.staff.empty.title") }}
      </h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">
        {{ t("office.staff.empty.description") }}
      </p>
    </div>

    <!-- Table -->
    <div v-else class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-xs sm:text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th
              class="px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground"
            >
              {{ t("office.staff.table.name") }}
            </th>
            <th
              class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell"
            >
              {{ t("office.staff.table.email") }}
            </th>
            <th
              class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-center text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell"
            >
              {{ t("office.staff.table.status") }}
            </th>
            <th
              class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell"
            >
              {{ t("common.dateCreated") }}
            </th>
            <th
              class="px-3 sm:px-4 py-2 sm:py-2.5 text-right text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground"
            >
              {{ t("common.actions") }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr
            v-for="staff in staffItems"
            :key="staff.id"
            class="transition-colors hover:bg-muted/20"
          >
            <td class="px-3 sm:px-4 py-2 sm:py-2.5">
              <div class="flex items-center gap-3">
                <img
                  v-if="staff.avatar_url"
                  :src="staff.avatar_url"
                  :alt="staff.name"
                  class="h-8 w-8 shrink-0 rounded-full object-cover"
                  referrerpolicy="no-referrer"
                />
                <div
                  v-else
                  class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary"
                >
                  <span class="text-xs font-semibold text-primary-foreground">{{ getAvatarInitials(staff.name, staff.email) }}</span>
                </div>
                <div>
                  <p class="font-medium text-foreground">{{ staff.name }}</p>
                  <p class="text-xs text-muted-foreground sm:hidden">{{ staff.email }}</p>
                  <!-- Mobile details -->
                  <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                    <StatusBadge :status="staff.status" size="sm" />
                  </div>
                </div>
              </div>
            </td>
            <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground sm:table-cell">{{ staff.email }}</td>
            <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-center sm:table-cell">
              <StatusBadge :status="staff.status" />
            </td>
            <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground md:table-cell">{{ formatDate(staff.created_at) }}</td>
            <td class="px-3 sm:px-4 py-2 sm:py-2.5 text-right">
              <TableActionMenu v-slot="{ close }">
                <button
                  v-can="'office.staff.remove'"
                          type="button"
                  class="text-danger"
                  @click="confirmRemove(staff); close()"
                >
                  <Trash2 :size="14" />
                  {{ t('common.remove') || 'Remove' }}
                </button>
              </TableActionMenu>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add Staff Modal -->
    <AnimatedTransition variant="scale">
      <div v-if="addModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeAddModal" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">{{ t('office.staff.addStaffTitle') }}</h2>
              <p class="text-sm text-muted-foreground">{{ t('office.staff.addStaffSubtitle') }}</p>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="closeAddModal">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <div class="px-5 py-3 border-b border-border">
            <div class="relative">
              <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
              <input
                v-model.trim="searchQuery"
                type="search"
                class="h-10 w-full rounded-md border border-input bg-background pl-9 pr-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
                :placeholder="t('office.staff.searchPlaceholder')"
                :aria-label="t('office.staff.searchPlaceholder')"
                autofocus
              >
            </div>
          </div>

          <div class="flex min-h-0 flex-1 overflow-y-auto">
            <div v-if="searching" class="flex items-center justify-center py-12 w-full">
              <Loader2 :size="24" class="animate-spin text-muted-foreground" />
            </div>
            <div v-else-if="searchResults.length === 0" class="flex flex-col items-center justify-center py-12 w-full text-center px-4">
              <UserX :size="24" class="text-muted-foreground" />
              <p class="mt-2 text-sm text-muted-foreground">
                {{ t('office.staff.noResults', 'No available staff members found.') }}
              </p>
            </div>
            <ul v-else class="divide-y divide-border w-full">
              <li
                v-for="user in searchResults"
                :key="user.id"
                class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-muted/30 transition-colors"
              >
                <div class="flex min-w-0 items-center gap-3">
                  <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    :alt="user.name"
                    class="h-8 w-8 shrink-0 rounded-full object-cover"
                    referrerpolicy="no-referrer"
                  />
                  <div
                    v-else
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary"
                  >
                    <span class="text-xs font-semibold text-primary-foreground">{{ getAvatarInitials(user.name, user.email) }}</span>
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-foreground">{{ user.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ user.email }}</p>
                    <p v-if="user.offices?.length" class="mt-0.5 text-xs text-muted-foreground">
                      <span class="inline-flex items-center gap-1 rounded bg-muted px-1.5 py-0.5 text-[11px] font-medium">
                        <Building2 :size="10" aria-hidden="true" />
                        {{ user.offices[0].name }}
                      </span>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  class="shrink-0 btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                  :disabled="addingUserId === user.id"
                  @click="addStaff(user)"
                >
                  <Loader2 v-if="addingUserId === user.id" :size="12" class="animate-spin" />
                  <template v-else>
                    <ArrowRightLeft v-if="user.offices?.length" :size="12" />
                    <UserPlus v-else :size="12" />
                  </template>
                  {{ user.offices?.length ? t('office.staff.reassignButton', 'Reassign') : t('office.staff.addButton') }}
                </button>
              </li>
            </ul>
          </div>

          <footer class="flex items-center justify-end border-t border-border px-5 py-3">
            <button type="button" class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2" @click="closeAddModal">
              {{ t('common.close') }}
            </button>
          </footer>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Remove Confirmation Dialog -->
    <AppConfirmDialog
      v-model:open="removeModalOpen"
      :title="t('office.staff.removeTitle', 'Remove Staff Member')"
      :confirm-label="t('common.remove')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doRemove"
      @cancel="removeModalOpen = false"
    >
      <template #description>
        {{ t('office.staff.removeConfirm', 'Are you sure you want to remove') }}
        <strong class="text-foreground">{{ removingItem?.name }}</strong>
        {{ t('office.staff.removeConfirmEnd', 'from this office?') }}
      </template>
    </AppConfirmDialog>
  </div>
</template>



<script setup>
import OfficeAssignmentNotice from "@/components/OfficeAssignmentNotice.vue";
import { computed, onMounted, ref, watch } from "vue";
import {
  AlertCircle,
  ArrowRightLeft,
  Building2,
  Loader2,
  RefreshCcw,
  Users,
  UserPlus,
  UserX,
  Trash2,
  Search,
  X,
} from "lucide-vue-next";
import AnimatedTransition from "@/components/animations/AnimatedTransition.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import TableActionMenu from "@/components/TableActionMenu.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import { apiErrorMessage, formatDate, getAvatarInitials } from "@/utils/format";



const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

const staffItems = ref([]);
const loading = ref(true);
const error = ref(null);

const addModalOpen = ref(false);
const searchQuery = ref("");
const searchResults = ref([]);
const searching = ref(false);
const addingUserId = ref(null);

const removeModalOpen = ref(false);
const removingItem = ref(null);

const resolvedOfficeId = computed(() => Number(auth.user?.offices?.[0]?.id) || null);



const pageTitle = computed(() => t("office.staff.title"));
const pageSubtitle = computed(() => t("office.staff.subtitle"));

let searchTimer = null;

watch(searchQuery, () => {
  window.clearTimeout(searchTimer);
  searchTimer = window.setTimeout(searchStaff, 300);
});

onMounted(async () => {
  await loadStaff();
});

watch(resolvedOfficeId, () => {
  addModalOpen.value = false;
  removeModalOpen.value = false;
  removingItem.value = null;
  searchResults.value = [];
  loadStaff();
});

let loadSequence = 0;
async function loadStaff() {
  const requestId = ++loadSequence;
  staffItems.value = [];
  error.value = null;
  if (!resolvedOfficeId.value) {
    loading.value = false;
    return;
  }

  loading.value = true;
  error.value = null;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/staff`);
    if (requestId !== loadSequence) return;
    staffItems.value = data.data ?? [];
  } catch (err) {
    if (requestId !== loadSequence) return;
    error.value = apiErrorMessage(
      err,
      t("office.staff.errors.loadFailed", "Failed to load office staff."),
    );
  } finally {
    if (requestId === loadSequence) loading.value = false;
  }
}

function openAddStaff() {
  searchQuery.value = "";
  searchResults.value = [];
  addModalOpen.value = true;
  searchStaff();
}

function closeAddModal() {
  addModalOpen.value = false;
  searchQuery.value = "";
  searchResults.value = [];
}

async function searchStaff() {
  if (!resolvedOfficeId.value) return;
  searching.value = true;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/staff/search`, {
      params: { q: searchQuery.value },
    });
    searchResults.value = data.data ?? [];
  } catch (err) {
    searchResults.value = [];
  } finally {
    searching.value = false;
  }
}

async function addStaff(user) {
  addingUserId.value = user.id;
  try {
    await api.post(`/offices/${resolvedOfficeId.value}/staff`, {
      user_id: user.id,
    });
    searchResults.value = searchResults.value.filter((u) => u.id !== user.id);
    ui.toastSuccess(t('office.staff.toast.added', { name: user.name }, 'Staff member added successfully'));
    await loadStaff();
  } catch (err) {
    const errMessage = apiErrorMessage(
      err,
      t("office.staff.errors.addFailed", "Failed to add staff member."),
    );
    error.value = errMessage;
    ui.toastError(errMessage);
  } finally {
    addingUserId.value = null;
  }
}

function confirmRemove(staff) {
  removingItem.value = staff;
  removeModalOpen.value = true;
}

async function doRemove() {
  if (!removingItem.value || !resolvedOfficeId.value) return;
  try {
    await api.delete(`/offices/${resolvedOfficeId.value}/staff/${removingItem.value.id}`);
    removeModalOpen.value = false;
    ui.toastSuccess(t('office.staff.toast.removed', 'Staff member removed successfully'));
    removingItem.value = null;
    await loadStaff();
  } catch (err) {
    const errMessage = apiErrorMessage(
      err,
      t("office.staff.errors.removeFailed", "Failed to remove staff member."),
    );
    error.value = errMessage;
    ui.toastError(errMessage);
  }
}
</script>
