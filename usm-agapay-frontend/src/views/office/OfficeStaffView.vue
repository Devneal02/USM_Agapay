<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('office.staff.kicker')"
      :title="pageTitle"
      :subtitle="pageSubtitle"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="loading"
          @click="loadStaff"
        >
          <RefreshCcw :size="15" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
          {{ t('common.refresh') }}
        </button>
      </template>
    </AppPageHeader>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <div v-if="!officeMeta && !loading" class="warning-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ t('office.staff.missingOfficeWarning') }}</span>
    </div>



    <section class="panel">
      <div class="panel-header">
        <h2 class="panel-title">{{ t('office.staff.currentSection.title') }}</h2>
        <span class="text-xs text-muted-foreground tabular-nums">{{ t('office.staff.currentSection.assignedCount', { count: staffItems.length }) }}</span>
      </div>

      <div class="table-wrap border-0 rounded-none">
        <table class="data-table">
          <thead>
            <tr>
              <th>{{ t('office.staff.table.name') }}</th>
              <th>{{ t('office.staff.table.email') }}</th>
              <th>{{ t('office.staff.table.status') }}</th>
              <th>{{ t('office.staff.table.otherOffices') }}</th>
              <th class="text-right">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td :colspan="5" class="p-0">
                <SkeletonLoader type="table-row" :lines="4" />
              </td>
            </tr>
            <tr v-else v-for="staff in staffItems" :key="staff.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ staff.name }}</p>
                <p class="text-xs text-muted-foreground font-mono-tabular">#{{ staff.id }}</p>
              </td>
              <td class="text-muted-foreground">{{ staff.email }}</td>
              <td>
                <span :class="['status-pill', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
                  {{ statusLabel(staff.status) }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">{{ otherOfficesLabel(staff) }}</td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button type="button" @click="close">
                    <Pencil :size="14" class="mr-1" />
                    {{ t('common.edit') }}
                  </button>
                </TableActionMenu>
              </td>
            </tr>
            <tr v-if="!loading && !staffItems.length">
              <td colspan="5">
                <EmptyState
                  variant="editorial"
                  :title="t('office.staff.empty.title')"
                  :description="t('office.staff.empty.description')"
                >
                  <template #icon><Users :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AlertCircle, Loader2, RefreshCcw, Users, Pencil } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, statusLabel } from '@/utils/format';

const props = defineProps({
  officeId: { type: String, default: null },
});

const route = useRoute();
const auth = useAuthStore();
const offices = useOfficesStore();
const ui = useUiStore();
const { t } = useI18n();

const staffItems = ref([]);
const loading = ref(false);
const error = ref(null);

const resolvedOfficeId = computed(() => {
  if (props.officeId) return Number(props.officeId);
  if (route.params.officeId) return Number(route.params.officeId);
  return auth.user?.office?.id ?? auth.user?.offices?.[0]?.id ?? null;
});

const officeMeta = computed(() => {
  if (! resolvedOfficeId.value) return null;
  return offices.items.find((o) => o.id === resolvedOfficeId.value)
      ?? auth.user?.offices?.find((o) => o.id === resolvedOfficeId.value)
      ?? null;
});

const pageTitle = computed(() => officeMeta.value
  ? t('office.staff.titleWithOffice', { name: officeMeta.value.name })
  : t('office.staff.title'));
const pageSubtitle = computed(
  () => t('office.staff.subtitle'),
);

onMounted(async () => {
  if (! offices.items.length) await offices.fetchOffices();
  await loadStaff();
});

async function loadStaff() {
  if (! resolvedOfficeId.value) return;
  loading.value = true;
  error.value = null;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/staff`);
    staffItems.value = data.data ?? [];
  } catch (err) {
    error.value = apiErrorMessage(err, t('office.staff.errors.loadFailed', 'Failed to load office staff.'));
  } finally {
    loading.value = false;
  }
}



function otherOfficesLabel(staff) {
  if (! staff.offices?.length) return '—';
  const codes = staff.offices
    .filter((o) => o.id !== resolvedOfficeId.value)
    .map((o) => o.code)
    .filter(Boolean);
  return codes.length ? codes.join(', ') : '—';
}
</script>
