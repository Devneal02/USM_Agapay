<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.dashboard.kicker')"
      :title="t('admin.dashboard.title')"
      :subtitle="t('admin.dashboard.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="reports.loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="reports.loading ? 'animate-spin' : ''" />
          {{ t('admin.dashboard.refresh') }}
        </button>
      </template>
    </AppPageHeader>

    <nav class="mb-6 flex flex-wrap items-center gap-2" :aria-label="t('admin.dashboard.quickLinksAria')">
      <RouterLink
        to="/admin/users"
        class="btn btn-ghost"
      >
        <Users :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.manageUsers') }}
      </RouterLink>
      <RouterLink
        to="/admin/audit"
        class="btn btn-ghost"
      >
        <FileClock :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.auditLog') }}
      </RouterLink>
      <RouterLink
        to="/admin/offices"
        class="btn btn-ghost"
      >
        <Building2 :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.offices') }}
      </RouterLink>
      <RouterLink
        to="/admin/arta"
        class="btn btn-ghost"
      >
        <ShieldCheck :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.artaCompliance') }}
      </RouterLink>
    </nav>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
      <template v-if="reports.loading">
        <div v-for="n in 4" :key="`sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <template v-else>
        <EditorialStatCard
          v-for="(stat, i) in stats"
          :key="stat.key"
          :label="stat.label"
          :value="stat.value"
          :caption="stat.caption"
          :icon="stat.icon"
          :accent="stat.accent"
          :animation-delay="`${i * 80}ms`"
        />
      </template>
    </section>

    <div v-if="reports.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ reports.error }}</span>
    </div>

    <div class="split-grid">
      <section class="editorial-card overflow-hidden">
        <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border">
          <div>
            <SectionLabel>{{ t('admin.dashboard.performance.kicker') }}</SectionLabel>
            <CardHeading class="mt-0.5">{{ t('admin.dashboard.performance.title') }}</CardHeading>
          </div>
          <RouterLink
            to="/office/reports"
            class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none"
          >
            {{ t('admin.dashboard.performance.fullReports') }} <ArrowRight :size="12" />
          </RouterLink>
        </header>

        <!-- Mobile performance card list (under md) -->
        <div class="md:hidden px-5 py-4 space-y-3">
          <div v-if="reports.loading" class="space-y-3" aria-busy="true" aria-live="polite">
            <SkeletonLoader
              v-for="n in 4"
              :key="`dash-perf-skel-${n}`"
              type="card"
            />
          </div>

          <article
            v-for="office in reports.offices.slice(0, 8)"
            v-else
            :key="`dash-perf-${office.id}`"
            class="rounded-lg border border-border bg-card p-3"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0 flex-1">
                <p class="font-medium text-foreground truncate">{{ office.name }}</p>
                <p class="text-xs text-muted-foreground font-mono-tabular">{{ office.code }}</p>
              </div>
              <div class="text-right shrink-0">
                <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('admin.dashboard.performance.columnScore') }}</p>
                <p class="font-mono-tabular text-lg font-semibold text-foreground">{{ office.performance_score }}</p>
              </div>
            </div>
            <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnServices') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.services_count }}</dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnStaff') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.staff_count }}</dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnOpen') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.open_tickets_count }}</dd>
              </div>
            </dl>
          </article>

          <p v-if="!reports.loading && !reports.offices.length" class="text-sm text-muted-foreground">
            {{ t('admin.dashboard.performance.empty') }}
          </p>
        </div>

        <!-- Desktop performance table (md+) -->
        <div class="table-wrap border-0 rounded-none hidden md:block">
          <table class="data-table">
            <thead>
              <tr>
                <th>{{ t('admin.dashboard.performance.columnOffice') }}</th>
                <th>{{ t('admin.dashboard.performance.columnServices') }}</th>
                <th>{{ t('admin.dashboard.performance.columnStaff') }}</th>
                <th>{{ t('admin.dashboard.performance.columnOpen') }}</th>
                <th>{{ t('admin.dashboard.performance.columnScore') }}</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="reports.loading">
                <tr>
                  <td :colspan="5" class="p-0">
                    <SkeletonLoader type="table-row" :lines="5" />
                  </td>
                </tr>
              </template>
              <template v-else>
                <tr v-for="office in reports.offices.slice(0, 8)" :key="office.id" class="row-hover">
                  <td>
                    <p class="font-medium text-foreground">{{ office.name }}</p>
                    <p class="font-mono-tabular text-xs text-muted-foreground">{{ office.code }}</p>
                  </td>
                  <td class="font-mono-tabular">{{ office.services_count }}</td>
                  <td class="font-mono-tabular">{{ office.staff_count }}</td>
                  <td class="font-mono-tabular">{{ office.open_tickets_count }}</td>
                  <td class="font-mono-tabular">{{ office.performance_score }}</td>
                </tr>
                <tr v-if="!reports.offices.length">
                  <td colspan="5" class="text-muted-foreground">{{ t('admin.dashboard.performance.empty') }}</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

      <section class="editorial-card">
        <header class="px-5 py-4 border-b border-border">
          <SectionLabel>{{ t('admin.dashboard.compliance.kicker') }}</SectionLabel>
          <CardHeading class="mt-0.5">{{ t('admin.dashboard.compliance.title') }}</CardHeading>
        </header>
        <div class="px-5 py-4 space-y-3">
          <template v-if="reports.loading">
            <SkeletonLoader type="text" :lines="4" />
          </template>
          <template v-else>
            <div
              v-for="row in complianceRows"
              :key="row.label"
              class="flex items-center justify-between text-sm"
            >
              <span class="text-muted-foreground">{{ row.label }}</span>
              <strong :class="['font-mono-tabular', row.color]">{{ row.value }}</strong>
            </div>
          </template>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import {
    AlertCircle,
    ArrowRight,
    Building2,
    Clock,
    FileClock,
    RefreshCcw,
    ShieldCheck,
    Star,
    Ticket,
    Users,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EditorialStatCard from '@/components/EditorialStatCard.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import CardHeading from '@/components/CardHeading.vue';
import { useReportsStore } from '@/stores/reports';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const reports = useReportsStore();

const stats = computed(() => [
  {
    key: 'total',
    label: t('admin.dashboard.stats.totalLabel'),
    value: reports.tickets?.total ?? 0,
    icon: Ticket,
    accent: 'var(--color-primary)',
    caption: t('admin.dashboard.stats.totalCaption'),
  },
  {
    key: 'open',
    label: t('admin.dashboard.stats.openLabel'),
    value: reports.tickets?.open ?? 0,
    icon: Clock,
    accent: '#d97706',
    caption: t('admin.dashboard.stats.openCaption'),
  },
  {
    key: 'compliance',
    label: t('admin.dashboard.stats.complianceLabel'),
    value: `${reports.arta?.compliance_rate ?? 100}%`,
    icon: ShieldCheck,
    accent: '#059669',
    caption: t('admin.dashboard.stats.complianceCaption'),
  },
  {
    key: 'evaluations',
    label: t('admin.dashboard.stats.evaluationsLabel'),
    value: `${reports.evaluations?.completion_rate ?? 0}%`,
    icon: Star,
    accent: '#6366f1',
    caption: t('admin.dashboard.stats.evaluationsCaption'),
  },
]);

const complianceRows = computed(() => [
  { label: t('admin.dashboard.compliance.tracked'), value: reports.arta?.total_tracked ?? 0, color: 'text-foreground' },
  { label: t('admin.dashboard.compliance.onTrack'), value: reports.arta?.on_track        ?? 0, color: 'text-primary' },
  { label: t('admin.dashboard.compliance.warning'), value: reports.arta?.warning         ?? 0, color: 'text-amber-700' },
  { label: t('admin.dashboard.compliance.breached'), value: reports.arta?.breached       ?? 0, color: 'text-red-700' },
]);

onMounted(load);

function load() {
    return reports.fetchReports();
}
</script>
