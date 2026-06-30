<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Star, ArrowRight, Clock, Inbox } from 'lucide-vue-next'
import AppPageHeader from '@/components/AppPageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import { useI18n } from '@/composables/useI18n'
import { useTicketsStore } from '@/stores/tickets'

const { t } = useI18n()
const router = useRouter()
const ticketsStore = useTicketsStore()

const loading = ref(true)
const resolvedTickets = ref([])

onMounted(async () => {
  try {
    loading.value = true
    await ticketsStore.fetchTickets({ status: 'waiting_for_evaluation' })
    // Tickets with status "waiting_for_evaluation" are pending evaluation.
    // Once evaluated, they change to "closed".
    resolvedTickets.value = ticketsStore.items.filter(t => t.status === 'waiting_for_evaluation')
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
})

</script>

<template>
  <div class="p-4 md:p-8 max-w-2xl mx-auto space-y-6">
    <AppPageHeader
      :kicker="t('evaluationPrompt.kicker')"
      :title="t('evaluationPrompt.title')"
      :subtitle="t('evaluationPrompt.subtitle')"
    />

    <div v-if="loading" class="flex justify-center p-8">
      <div class="animate-pulse space-y-4 w-full">
        <div class="h-16 bg-muted rounded-xl w-full"></div>
        <div class="h-16 bg-muted rounded-xl w-full"></div>
      </div>
    </div>

    <div v-else-if="resolvedTickets.length === 0" class="panel panel-body mt-4">
      <EmptyState
        title="No Pending Evaluations"
        description="You don't have any resolved tickets that need your evaluation right now."
      >
        <template #icon><Inbox :size="22" /></template>
      </EmptyState>
      
      <div class="flex justify-center mt-6">
        <button
          class="text-sm text-muted-foreground hover:text-foreground transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded"
          @click="router.push('/dashboard')"
        >
          {{ t('evaluationPrompt.backToDashboard') }}
        </button>
      </div>
    </div>

    <template v-else>
      <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-lg px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <p class="font-medium">You must complete your evaluation before filing a new ticket.</p>
        <p class="mt-1 text-amber-700 dark:text-amber-300/80">Please submit your feedback below to proceed.</p>
      </div>

      <p
        v-if="resolvedTickets.length > 1"
        class="font-mono-tabular text-xs text-muted-foreground -mt-3"
      >
        {{ t('evaluationPrompt.pendingCount', { count: resolvedTickets.length }) }}
      </p>

      <section class="editorial-card overflow-hidden">
        <div
          v-for="(t_item, i) in resolvedTickets"
          :key="t_item.id"
          class="flex items-center gap-3 px-5 py-4 border-b border-border last:border-b-0 motion-reduce:[animation:none!important] animate-slide-up"
          :style="{ animationDelay: `${i * 60}ms` }"
        >
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1">
              <span class="font-mono-tabular text-xs text-muted-foreground">{{ t_item.id }}</span>
              <span class="inline-flex items-center gap-1 text-xs text-amber-700">
                <Clock :size="11" /> {{ t('evaluationPrompt.awaiting') }}
              </span>
            </div>
            <p class="text-[15px] text-foreground truncate leading-snug">{{ t_item.title }}</p>
            <p class="mt-1 text-xs text-muted-foreground font-mono-tabular">{{ t_item.service?.name }} · {{ t('evaluationPrompt.resolvedOn', { date: t_item.resolved_at ? new Date(t_item.resolved_at).toLocaleDateString() : '' }) }}</p>
          </div>
          <button
            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-foreground text-background rounded-md text-sm font-medium hover:opacity-90 transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-foreground focus-visible:ring-offset-2"
            @click="router.push({ path: '/evaluations/form', query: { ticket_id: t_item.id } })"
          >
            {{ t('evaluationPrompt.evaluate') }} <ArrowRight :size="14" />
          </button>
        </div>
      </section>

      <div class="flex items-center justify-between mt-6">
        <button
          class="text-sm text-muted-foreground hover:text-foreground transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded"
          @click="router.push('/dashboard')"
        >
          {{ t('evaluationPrompt.backToDashboard') }}
        </button>
      </div>

      <p class="text-xs text-muted-foreground text-center motion-reduce:[animation:none!important] animate-slide-up" style="animation-delay: 220ms;">
        {{ t('evaluationPrompt.complianceNote') }}
      </p>
    </template>
  </div>
</template>
