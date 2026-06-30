<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.staff.kicker')"
      :title="t('admin.staff.title')"
      :subtitle="t('admin.staff.subtitle')"
    />

    <div class="toolbar">
      <select v-model="officeId" class="select max-w-[320px]" :aria-label="t('admin.staff.selectOfficeAria')">
        <option value="">{{ t('admin.staff.selectOffice') }}</option>
        <option v-for="office in availableOffices" :key="office.id" :value="office.id">
          {{ office.name }}
        </option>
      </select>
      <button type="button" class="btn btn-ghost" :disabled="loading || !officeId" @click="loadStaff">
        <RefreshCcw :size="15" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
        {{ t('admin.staff.refresh') }}
      </button>
    </div>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <section class="panel mb-4">
      <div class="panel-header">
        <h2 class="panel-title">{{ t('admin.staff.addStaffPanelTitle') }}</h2>
      </div>
      <form class="panel-body flex flex-wrap items-end gap-3" @submit.prevent="addStaff">
        <FeedbackInput
          class="min-w-[220px] flex-1"
          :label="t('admin.staff.userIdLabel')"
          input-id="staff-user-id"
          required
          :hint="t('admin.staff.userIdHint')"
          :state="(addAttempted && !staffUserId) ? 'error' : 'idle'"
          :error="(addAttempted && !staffUserId) ? t('admin.staff.userIdRequired') : ''"
        >
          <template #default="{ inputId }">
            <input
              :id="inputId"
              v-model.number="staffUserId"
              type="number"
              class="input"
              min="1"
              :placeholder="t('admin.staff.userIdPlaceholder')"
            >
          </template>
        </FeedbackInput>
        <button type="submit" class="btn btn-primary" :disabled="loading || !officeId || !staffUserId">
          <Loader2 v-if="adding" :size="16" class="animate-spin motion-reduce:animate-none" />
          <UserPlus v-else :size="16" aria-hidden="true" />
          {{ t('admin.staff.addStaffSubmit') }}
        </button>
      </form>
    </section>

    <!-- Mobile card list (under md) -->
    <div class="md:hidden space-y-3">
      <div v-if="loading" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 3"
          :key="`staff-mob-skel-${n}`"
          type="card"
        />
      </div>

      <article
        v-for="staff in staffItems"
        v-else
        :key="`staff-mob-${staff.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground truncate">{{ staff.name }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground truncate">{{ staff.email }}</p>
          </div>
          <span :class="['status-pill shrink-0', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
            {{ titleCase(staff.status) }}
          </span>
        </div>

        <div class="text-xs">
          <p class="text-muted-foreground">{{ t('admin.staff.columnAssignedOffices') }}</p>
          <p class="mt-0.5 text-foreground break-words">{{ (staff.offices ?? []).map((office) => office.code).join(', ') || '—' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-border/60">
          <button
            type="button"
            class="btn btn-danger min-h-[44px] w-full"
            :disabled="loading"
            @click="removeStaff(staff.id)"
          >
            <Loader2 v-if="removingId === staff.id" :size="14" class="animate-spin motion-reduce:animate-none" />
            {{ t('admin.staff.remove') }}
          </button>
        </div>
      </article>

      <EmptyState
        v-if="!loading && !staffItems.length"
        variant="editorial"
        :title="t('admin.staff.emptyTitle')"
        :description="t('admin.staff.emptyDescription')"
      >
        <template #icon><Users :size="22" /></template>
      </EmptyState>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap hidden md:block">
      <table class="data-table">
        <thead>
          <tr>
            <th>{{ t('admin.staff.columnName') }}</th>
            <th>{{ t('admin.staff.columnEmail') }}</th>
            <th>{{ t('admin.staff.columnStatus') }}</th>
            <th>{{ t('admin.staff.columnAssignedOffices') }}</th>
            <th class="text-right">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="loading">
            <tr>
              <td :colspan="5" class="p-0">
                <SkeletonLoader type="table-row" :lines="4" />
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="staff in staffItems" :key="staff.id" class="row-hover">
              <td class="font-semibold text-foreground">{{ staff.name }}</td>
              <td class="text-muted-foreground">{{ staff.email }}</td>
              <td>
                <span :class="['status-pill', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
                  {{ titleCase(staff.status) }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">{{ (staff.offices ?? []).map((office) => office.code).join(', ') || '—' }}</td>
              <td class="text-right">
                <button type="button" class="btn btn-danger" :disabled="loading" @click="removeStaff(staff.id)">
                  <Loader2 v-if="removingId === staff.id" :size="14" class="animate-spin motion-reduce:animate-none" />
                  {{ t('admin.staff.remove') }}
                </button>
              </td>
            </tr>
            <tr v-if="!staffItems.length">
              <td colspan="5">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.staff.emptyTitle')"
                  :description="t('admin.staff.emptyDescription')"
                >
                  <template #icon><Users :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import {
    AlertCircle,
    Loader2,
    RefreshCcw,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { apiErrorMessage, titleCase } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const auth = useAuthStore();
const offices = useOfficesStore();
const officeId = ref('');
const staffUserId = ref(null);
const staffItems = ref([]);
const loading = ref(false);
const adding = ref(false);
const removingId = ref(null);
const error = ref(null);
const addAttempted = ref(false);

const availableOffices = computed(() => {
    if (auth.isSystemAdmin) return offices.items;
    return auth.user?.offices ?? [];
});

watch(officeId, () => {
    if (officeId.value) loadStaff();
});

onMounted(async () => {
    await offices.fetchOffices();
    officeId.value = availableOffices.value[0]?.id ?? '';
});

async function loadStaff() {
    if (! officeId.value) return;
    loading.value = true;
    error.value = null;
    try {
        const { data } = await api.get(`/offices/${officeId.value}/staff`);
        staffItems.value = data.data ?? [];
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.load'));
    } finally {
        loading.value = false;
    }
}

async function addStaff() {
    addAttempted.value = true;
    if (!staffUserId.value) return;
    adding.value = true;
    error.value = null;
    try {
        await api.post(`/offices/${officeId.value}/staff`, { user_id: staffUserId.value });
        staffUserId.value = null;
        addAttempted.value = false;
        await loadStaff();
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.add'));
    } finally {
        adding.value = false;
    }
}

async function removeStaff(userId) {
    removingId.value = userId;
    error.value = null;
    try {
        await api.delete(`/offices/${officeId.value}/staff/${userId}`);
        await loadStaff();
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.remove'));
    } finally {
        removingId.value = null;
    }
}
</script>
