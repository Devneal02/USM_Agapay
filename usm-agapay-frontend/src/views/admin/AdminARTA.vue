<script setup>
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue'
import AppPageHeader from '@/components/AppPageHeader.vue'
import SectionLabel from '@/components/SectionLabel.vue'
import CardHeading from '@/components/CardHeading.vue'
import { AlertTriangle, CheckCircle2, XCircle, TrendingUp } from 'lucide-vue-next'
import { computed, ref } from 'vue'

// Set to true while the dashboard is fetching compliance data from the API.
// Defaults to false since the current dataset is hardcoded for the prototype.
const loading = ref(false)

const TICKETS = [
  { id: 'USM-2024-0895', title: 'Diploma Replacement', office: "Registrar's Office", client: 'Roberto Cruz', arta: 'Highly Technical', daysAllowed: 20, daysUsed: 20, status: 'breach' },
  { id: 'USM-2024-0891', title: 'Transcript of Records', office: "Registrar's Office", client: 'Juan Dela Cruz', arta: 'Highly Technical', daysAllowed: 7, daysUsed: 5, status: 'warning' },
  { id: 'USM-2024-0889', title: 'Authentication of Documents', office: "Registrar's Office", client: 'Rina Santos', arta: 'Technical', daysAllowed: 10, daysUsed: 8, status: 'warning' },
  { id: 'USM-2024-0888', title: 'Enrollment Verification', office: "Registrar's Office", client: 'Maria Garcia', arta: 'Simple', daysAllowed: 3, daysUsed: 1, status: 'compliant' },
  { id: 'USM-2024-0882', title: 'Authentication of Documents', office: "Registrar's Office", client: 'Lisa Tan', arta: 'Technical', daysAllowed: 10, daysUsed: 4, status: 'compliant' },
  { id: 'USM-2024-0877', title: 'Scholarship Processing', office: 'Finance Office', client: 'Pedro Santos', arta: 'Highly Technical', daysAllowed: 30, daysUsed: 12, status: 'compliant' },
]

const MONTHLY_DATA = [
  { month: 'Jul', compliant: 94, warning: 5, breach: 1 },
  { month: 'Aug', compliant: 91, warning: 7, breach: 2 },
  { month: 'Sep', compliant: 88, warning: 9, breach: 3 },
  { month: 'Oct', compliant: 92, warning: 6, breach: 2 },
  { month: 'Nov', compliant: 95, warning: 4, breach: 1 },
  { month: 'Dec', compliant: 87, warning: 9, breach: 4 },
]

const STATUS_CONFIG = {
  compliant: { label: 'Compliant', bar: 'bg-emerald-500', barVar: '#059669', text: 'text-emerald-700', bg: 'bg-emerald-50 dark:bg-emerald-500/10', border: 'border-emerald-200' },
  warning:   { label: 'Warning',   bar: 'bg-amber-500',   barVar: '#d97706', text: 'text-amber-700',   bg: 'bg-amber-50 dark:bg-amber-500/10',   border: 'border-amber-200 dark:border-amber-500/20' },
  breach:    { label: 'Breach',    bar: 'bg-red-500',     barVar: '#dc2626', text: 'text-red-700',     bg: 'bg-red-50 dark:bg-red-500/10',     border: 'border-red-200 dark:border-red-500/20' },
}

const TABLE_COLUMNS = ['Ticket ID', 'Service', 'Office', 'Client', 'ARTA Class', 'Days Used / Allowed', 'Status', 'Action']

const statusKeys = ['compliant', 'warning', 'breach']

const counts = computed(() => ({
  compliant: TICKETS.filter(t => t.status === 'compliant').length,
  warning: TICKETS.filter(t => t.status === 'warning').length,
  breach: TICKETS.filter(t => t.status === 'breach').length,
}))

function statusPct(status) {
  return Math.round((counts.value[status] / TICKETS.length) * 100)
}

function ticketPct(ticket) {
  return Math.min(100, Math.round((ticket.daysUsed / ticket.daysAllowed) * 100))
}

function artaClasses(arta) {
  if (arta === 'Simple') return 'status-pill-emerald'
  if (arta === 'Technical') return 'status-pill-amber'
  return 'status-pill-red'
}

function rowBgClass(status) {
  if (status === 'breach') return 'bg-red-50 dark:bg-red-500/10/30'
  if (status === 'warning') return 'bg-amber-50 dark:bg-amber-500/10/20'
  return ''
}
</script>

<template>
  <div class="p-4 md:p-8 max-w-[1400px] mx-auto space-y-6">
    <AppPageHeader
      kicker="Compliance"
      title="ARTA Compliance Dashboard"
      subtitle="Monitor Anti-Red Tape Act processing time compliance across all offices."
    />

    <!-- Status Summary Cards -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-3 md:gap-4">
      <div
        v-for="(status, idx) in statusKeys"
        :key="status"
        :class="['stat-block', STATUS_CONFIG[status].bg, STATUS_CONFIG[status].border]"
        :style="{ animationDelay: (idx * 80) + 'ms', '--accent-color': STATUS_CONFIG[status].barVar }"
      >
        <div class="flex items-center justify-between">
          <div :class="['flex items-center gap-2', STATUS_CONFIG[status].text]">
            <CheckCircle2 v-if="status === 'compliant'" :size="14" />
            <AlertTriangle v-else-if="status === 'warning'" :size="14" />
            <XCircle v-else :size="14" />
            <p class="text-[11px] tracking-[0.14em] uppercase font-medium">{{ STATUS_CONFIG[status].label }}</p>
          </div>
          <span :class="['font-mono-tabular text-3xl md:text-4xl font-medium', STATUS_CONFIG[status].text]">{{ counts[status] }}</span>
        </div>
        <div class="w-full h-1.5 bg-card/60 dark:bg-card/40 rounded-full mt-4">
          <div :class="['h-full rounded-full', STATUS_CONFIG[status].bar]" :style="{ width: statusPct(status) + '%' }" />
        </div>
        <p :class="['text-xs mt-2', STATUS_CONFIG[status].text]">{{ statusPct(status) }}% of all tracked tickets</p>
      </div>
    </section>

    <!-- Chart (HTML/CSS bar chart replacing recharts) -->
    <section class="editorial-card p-5">
      <header class="mb-4">
        <SectionLabel>Trend</SectionLabel>
        <CardHeading tag="h3" size="lg" class="mt-0.5 flex items-center gap-2">
          <TrendingUp :size="16" class="text-primary" /> Monthly ARTA Compliance Trend (%)
        </CardHeading>
      </header>
      <div class="flex items-end gap-4 h-[200px]">
        <div
          v-for="item in MONTHLY_DATA"
          :key="item.month"
          class="flex-1 flex flex-col items-center justify-end h-full gap-0.5"
        >
          <div class="flex items-end gap-[3px] h-full">
            <!-- Compliant bar -->
            <div
              class="w-3.5 bg-emerald-500 rounded-t-sm"
              :style="{ height: (item.compliant / 100) * 100 + '%' }"
              :title="'Compliant: ' + item.compliant + '%'"
            />
            <!-- Warning bar -->
            <div
              class="w-3.5 bg-amber-500 rounded-t-sm"
              :style="{ height: (item.warning / 100) * 100 + '%' }"
              :title="'Warning: ' + item.warning + '%'"
            />
            <!-- Breach bar -->
            <div
              class="w-3.5 bg-red-500 rounded-t-sm"
              :style="{ height: (item.breach / 100) * 100 + '%' }"
              :title="'Breach: ' + item.breach + '%'"
            />
          </div>
          <span class="text-xs text-muted-foreground mt-1">{{ item.month }}</span>
        </div>
      </div>
      <!-- Chart Legend -->
      <div class="flex items-center gap-4 mt-3 justify-center">
        <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
          <span class="inline-block w-2.5 h-2.5 rounded-sm bg-emerald-500" /> Compliant %
        </div>
        <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
          <span class="inline-block w-2.5 h-2.5 rounded-sm bg-amber-500" /> Warning %
        </div>
        <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
          <span class="inline-block w-2.5 h-2.5 rounded-sm bg-red-500" /> Breach %
        </div>
      </div>
    </section>

    <!-- Ticket Table -->
    <section class="editorial-card overflow-hidden">
      <div class="px-5 py-4 border-b border-border flex items-center justify-between">
        <div>
          <SectionLabel>Active</SectionLabel>
          <CardHeading tag="h3" size="lg" class="mt-0.5">Active Tickets — Compliance Status</CardHeading>
        </div>
        <div class="flex items-center gap-2">
          <select class="text-xs border border-border rounded-md px-2 py-1.5 bg-card text-foreground focus:outline-none">
            <option>All Offices</option>
            <option>Registrar's Office</option>
            <option>Finance Office</option>
          </select>
        </div>
      </div>
      <!-- Mobile ARTA ticket card list (under md) -->
      <div class="md:hidden px-5 py-4 space-y-3">
        <div v-if="loading" class="space-y-3" aria-busy="true" aria-live="polite">
          <SkeletonLoader
            v-for="n in 4"
            :key="`arta-mob-skel-${n}`"
            type="card"
          />
        </div>

        <article
          v-for="ticket in TICKETS"
          v-else
          :key="`arta-mob-${ticket.id}`"
          :class="['rounded-lg border p-3 space-y-2.5', STATUS_CONFIG[ticket.status].border, rowBgClass(ticket.status)]"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold text-foreground truncate">{{ ticket.title }}</p>
              <p class="font-mono-tabular text-xs text-muted-foreground">{{ ticket.id }}</p>
            </div>
            <span
              :class="['inline-flex items-center gap-1 text-[11px] border rounded-full px-2 py-0.5 font-medium shrink-0', STATUS_CONFIG[ticket.status].bg, STATUS_CONFIG[ticket.status].border, STATUS_CONFIG[ticket.status].text]"
            >
              <CheckCircle2 v-if="ticket.status === 'compliant'" :size="12" />
              <AlertTriangle v-else-if="ticket.status === 'warning'" :size="12" />
              <XCircle v-else :size="12" />
              {{ STATUS_CONFIG[ticket.status].label }}
            </span>
          </div>

          <dl class="text-xs space-y-1">
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">Office</dt>
              <dd class="text-right text-foreground truncate max-w-[60%]">{{ ticket.office }}</dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">Client</dt>
              <dd class="text-right text-foreground truncate max-w-[60%]">{{ ticket.client }}</dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">ARTA Class</dt>
              <dd>
                <span :class="['text-[11px] px-2 py-0.5 rounded-full border font-medium', artaClasses(ticket.arta)]">
                  {{ ticket.arta }}
                </span>
              </dd>
            </div>
          </dl>

          <div class="flex items-center gap-2 pt-1 border-t border-border/60">
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-1.5 bg-muted rounded-full">
                  <div
                    :class="['h-full rounded-full', STATUS_CONFIG[ticket.status].bar]"
                    :style="{ width: ticketPct(ticket) + '%' }"
                  />
                </div>
                <span class="text-xs text-muted-foreground whitespace-nowrap">{{ ticket.daysUsed }} / {{ ticket.daysAllowed }}d</span>
              </div>
            </div>
            <button
              v-if="ticket.status !== 'compliant'"
              class="text-xs px-3 py-1.5 min-h-[44px] rounded-md border font-medium transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
              :class="ticket.status === 'breach'
                ? 'border-red-300 text-red-600 dark:text-red-400 hover:bg-red-50 dark:bg-red-500/10'
                : 'border-amber-300 text-amber-700 hover:bg-amber-50 dark:bg-amber-500/10'"
            >
              {{ ticket.status === 'breach' ? 'Escalate' : 'Prioritize' }}
            </button>
          </div>
        </article>
      </div>

      <!-- Desktop ARTA table (md+) -->
      <div class="table-wrap border-0 rounded-none hidden md:block">
      <table class="w-full">
        <thead>
          <tr class="bg-muted/30 border-b border-border">
            <th
              v-for="col in TABLE_COLUMNS"
              :key="col"
              class="text-left px-4 py-3 text-[11px] tracking-[0.14em] uppercase text-muted-foreground font-medium whitespace-nowrap"
            >
              {{ col }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="loading">
            <tr>
              <td :colspan="8" class="p-0">
                <SkeletonLoader type="table-row" :lines="4" />
              </td>
            </tr>
          </template>
          <template v-else>
            <tr
              v-for="ticket in TICKETS"
              :key="ticket.id"
              :class="['row-hover', rowBgClass(ticket.status)]"
            >
            <td class="px-4 py-3"><span class="font-mono-tabular text-xs text-muted-foreground">{{ ticket.id }}</span></td>
            <td class="px-4 py-3"><span class="text-sm text-foreground">{{ ticket.title }}</span></td>
            <td class="px-4 py-3"><span class="text-sm text-muted-foreground">{{ ticket.office }}</span></td>
            <td class="px-4 py-3"><span class="text-sm text-muted-foreground">{{ ticket.client }}</span></td>
            <td class="px-4 py-3">
              <span :class="['text-xs px-2 py-0.5 rounded-full border font-medium', artaClasses(ticket.arta)]">
                {{ ticket.arta }}
              </span>
            </td>
            <td class="px-4 py-3">
              <div class="flex items-center gap-2">
                <div class="w-24 h-1.5 bg-muted rounded-full">
                  <div
                    :class="['h-full rounded-full', STATUS_CONFIG[ticket.status].bar]"
                    :style="{ width: ticketPct(ticket) + '%' }"
                  />
                </div>
                <span class="text-xs text-muted-foreground whitespace-nowrap">{{ ticket.daysUsed }} / {{ ticket.daysAllowed }}d</span>
              </div>
            </td>
            <td class="px-4 py-3">
              <span :class="['inline-flex items-center gap-1.5 text-xs border rounded-full px-2.5 py-1 font-medium', STATUS_CONFIG[ticket.status].bg, STATUS_CONFIG[ticket.status].border, STATUS_CONFIG[ticket.status].text]">
                <CheckCircle2 v-if="ticket.status === 'compliant'" :size="14" />
                <AlertTriangle v-else-if="ticket.status === 'warning'" :size="14" />
                <XCircle v-else :size="14" />
                {{ STATUS_CONFIG[ticket.status].label }}
              </span>
            </td>
            <td class="px-4 py-3">
              <button
                v-if="ticket.status !== 'compliant'"
                class="text-xs px-3 py-1 rounded-md border font-medium transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :class="ticket.status === 'breach'
                  ? 'border-red-300 text-red-600 dark:text-red-400 hover:bg-red-50 dark:bg-red-500/10'
                  : 'border-amber-300 text-amber-700 hover:bg-amber-50 dark:bg-amber-500/10'"
              >
                {{ ticket.status === 'breach' ? 'Escalate' : 'Prioritize' }}
              </button>
            </td>
          </tr>
          </template>
        </tbody>
      </table>
      </div>
    </section>
  </div>
</template>
