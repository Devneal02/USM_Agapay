<template>
  <div class="p-4 md:p-8 max-w-[1400px] mx-auto space-y-6">
    <AppPageHeader
      :kicker="t('dashboard.executive.kicker', 'Executive Dashboard')"
      :title="t('dashboard.welcomeName', { name: auth.user?.first_name || auth.user?.name || 'there' })"
      :subtitle="t('dashboard.executive.subtitle')"
    />

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <template v-if="reports.loading && !reports.tickets">
        <div v-for="n in 4" :key="`exec-sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
        <StatCard
          v-for="(stat, i) in execCards"
          :key="stat.key"
          :label="stat.label"
          :value="stat.value"
          :sublabel="stat.caption"
          :icon="stat.icon"
          :accent="stat.accent"
          class="motion-reduce:[animation:none!important] animate-slide-up"
          :style="{ animationDelay: `${i * 80}ms` }"
        />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-5">
      <section class="lg:col-span-2 editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up" style="animation-delay: 240ms">
        <header class="mb-4">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('dashboard.executive.performance.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('dashboard.executive.performance.title') }}</h2>
        </header>
        <div v-if="reports.loading" class="space-y-3">
          <SkeletonLoader v-for="n in 5" :key="`opsk-${n}`" type="text" :lines="1" />
        </div>
        <div v-else class="space-y-4">
          <TransitionGroup name="office-row" tag="div" class="space-y-4">
            <div v-for="office in (reports.offices || []).slice(0, 8)" :key="office.id" class="flex items-center gap-3">
              <span class="text-sm text-foreground w-32 shrink-0 truncate">{{ office.name }}</span>
              <div class="flex-1 h-3 bg-muted rounded-full overflow-hidden">
                <div
                  :class="['h-full rounded-full', (office.metrics?.arta_compliance_rate || 100) >= 95 ? 'bg-emerald-500' : (office.metrics?.arta_compliance_rate || 100) >= 88 ? 'bg-amber-500' : 'bg-red-500']"
                  :style="{ width: `${office.metrics?.arta_compliance_rate || 100}%` }"
                />
              </div>
              <span class="font-mono-tabular text-xs font-medium w-24 text-right">
                {{ t('dashboard.executive.performance.resolved', { count: office.metrics?.resolved_tickets || 0 }) }}
              </span>
            </div>
          </TransitionGroup>
          <div v-if="!reports.offices || reports.offices.length === 0" class="text-sm text-muted-foreground text-center py-4">
            {{ t('dashboard.executive.performance.empty') }}
          </div>
        </div>
      </section>

      <section class="editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up" style="animation-delay: 300ms">
        <header class="mb-4">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('dashboard.executive.quickLinks.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('dashboard.executive.quickLinks.title') }}</h2>
        </header>
        <div class="space-y-2">
          <RouterLink
            v-for="(link, idx) in adminLinks"
            :key="link.to"
            :to="link.to"
            :style="{ animationDelay: `${360 + idx * 60}ms` }"
            class="motion-reduce:[animation:none!important] animate-slide-up group block w-full text-left px-4 py-3 bg-muted/30 hover:bg-muted/60 rounded-lg text-sm text-foreground font-medium flex justify-between items-center transition-all duration-200 ease-out hover:scale-[1.01] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          >
            {{ link.label }} <ArrowRight :size="14" class="text-muted-foreground transition-transform group-hover:translate-x-1 motion-reduce:transition-none" />
          </RouterLink>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Ticket, AlertTriangle, ShieldCheck, Users, ArrowRight } from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import { useReportsStore } from '@/stores/reports';
import { useI18n } from '@/composables/useI18n';
import { useFormat } from '@/composables/useFormat';

const reports = useReportsStore();
const { t } = useI18n();
const auth = useAuthStore();
const { formatNumber } = useFormat();

const notAvailable = computed(() => t('dashboard.executive.metrics.notAvailable', 'N/A'));

const execCards = computed(() => [
  {
    key: 'total',
    label: t('dashboard.executive.stats.total.label'),
    value: reports.tickets?.total || 0,
    icon: Ticket,
    accent: 'blue',
    caption: t('dashboard.executive.stats.total.caption'),
  },
  {
    key: 'open',
    label: t('dashboard.executive.stats.open.label'),
    value: reports.tickets?.open || 0,
    icon: AlertTriangle,
    accent: 'amber',
    caption: t('dashboard.executive.stats.open.caption', { count: formatNumber(reports.offices?.length || 0) }),
  },
  {
    key: 'compliance',
    label: t('dashboard.executive.stats.compliance.label'),
    value: `${formatNumber(reports.arta?.compliance_rate || 100)}%`,
    icon: ShieldCheck,
    accent: 'emerald',
    caption: t('dashboard.executive.stats.compliance.caption'),
  },
  {
    key: 'evaluations',
    label: t('dashboard.executive.stats.evaluations.label'),
    value: reports.evaluations?.total || 0,
    icon: Users,
    accent: 'purple',
    caption: t('dashboard.executive.stats.evaluations.caption', {
      rating: reports.evaluations?.average_rating
        ? formatNumber(reports.evaluations.average_rating)
        : notAvailable.value,
    }),
  },
]);

const adminLinks = computed(() => [
  { to: '/admin/offices',  label: t('dashboard.executive.adminLinks.offices') },
  { to: '/admin/users',    label: t('dashboard.executive.adminLinks.users') },
  { to: '/admin/services', label: t('dashboard.executive.adminLinks.services') },
  { to: '/admin/arta',     label: t('dashboard.executive.adminLinks.arta') },
]);
</script>

<style scoped>
.office-row-enter-active,
.office-row-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.office-row-enter-from { opacity: 0; transform: translateY(-4px); }
.office-row-leave-to   { opacity: 0; transform: translateX(8px); }
.office-row-move       { transition: transform 200ms ease-out; }
</style>
