<template>
  <div class="flex min-w-0 flex-col gap-4 lg:h-[calc(100dvh-7rem)] lg:flex-row lg:overflow-hidden">
    <div v-if="loading" class="flex-1 flex items-center justify-center">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
    </div>
    
    <!-- Left Panel -->
    <div v-else-if="ticket" class="min-w-0 flex-1 overflow-y-auto lg:border-r lg:border-border lg:pr-4 pb-12">
      <!-- Header -->
      <div class="bg-card border border-border rounded-lg p-4 mb-4" :class="ticket.arta_metric?.breached ? 'border-red-200 dark:border-red-500/20' : ''">
        <div class="flex items-start justify-between flex-wrap gap-3">
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
              <span class="text-xs font-mono text-muted-foreground">{{ ticket.id }}</span>
              <AnimatedTransition :key="ticket.status" variant="scale" :duration="200">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700 transition-colors duration-300 ease-out">
                  {{ statusLabel }}
                </span>
              </AnimatedTransition>
              <span v-if="ticket.service?.priority_level" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700 transition-colors duration-300 ease-out">
                {{ ticket.service.priority_level }}
              </span>
            </div>
            <h1 class="text-pretty text-foreground font-semibold" :style="{ fontSize: '16px' }">{{ ticket.title }}</h1>
          </div>
          
          <!-- ARTA Countdown -->
          <div v-if="ticket.arta_metric" class="bg-card border rounded-lg p-3 text-center min-w-[120px]" 
               :class="ticket.arta_metric.breached ? 'bg-red-50 dark:bg-red-500/10 border-red-200 dark:border-red-500/20' : 'border-border'">
            <div v-if="ticket.arta_metric.breached" class="flex items-center gap-1 text-red-600 dark:text-red-400 text-xs font-medium mb-1">
              <AlertTriangle :size="12" /> {{ t('workspace.arta.breach', 'Breached') }}
            </div>
            <div v-else-if="ticket.arta_metric.warned_at" class="flex items-center gap-1 text-amber-600 dark:text-amber-400 text-xs font-medium mb-1">
              <AlertTriangle :size="12" /> {{ t('workspace.arta.warning', 'Warning') }}
            </div>
            <div v-else class="flex items-center gap-1 text-emerald-600 dark:text-emerald-400 text-xs font-medium mb-1">
              <Clock :size="12" /> {{ t('workspace.arta.onTrack', 'On Track') }}
            </div>
            
            <div :class="ticket.arta_metric.breached ? 'text-red-700' : 'text-foreground'" class="font-bold tabular-nums" :style="{ fontSize: '24px', lineHeight: 1 }">
              {{ Math.max(0, ticket.arta_metric.remaining_time || 0) }}
            </div>
            <div :class="ticket.arta_metric.breached ? 'text-red-500' : 'text-muted-foreground'" class="text-xs">
              {{ t('workspace.arta.dayRemaining', 'Days remaining') }}
            </div>
            
            <div class="w-full h-1.5 bg-muted rounded-full mt-2 overflow-hidden">
              <div class="h-full rounded-full transition-all duration-500" 
                   :class="ticket.arta_metric.breached ? 'bg-red-500' : (ticket.arta_metric.warned_at ? 'bg-amber-500' : 'bg-emerald-500')"
                   :style="{ width: breachPct + '%' }" />
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-border">
          <button
            v-if="['open', 'in_progress', 'submitted'].includes(ticket.status)"
            @click="modal = 'transfer'"
            :class="[
              'min-h-[40px] flex flex-1 items-center justify-center gap-1.5 rounded-md border border-border px-3 py-1.5 text-xs text-foreground hover:bg-muted transition-all duration-200 sm:flex-none',
              actionPulse === 'transfer' ? 'animate-pulse motion-reduce:animate-none' : ''
            ]"
          >
            <ArrowRightLeft :size="12" /> {{ t('ticket.detail.actions.transfer', 'Transfer') }}
          </button>
          
          <button
            v-if="['open', 'in_progress'].includes(ticket.status)"
            @click="modal = 'resolve'"
            :class="[
              'min-h-[40px] flex flex-1 items-center justify-center gap-1.5 rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 transition-all duration-200 sm:flex-none',
              actionPulse === 'resolve' ? 'animate-pulse motion-reduce:animate-none' : ''
            ]"
          >
            <CheckCircle2 :size="12" /> {{ t('ticket.detail.actions.resolve', 'Resolve') }}
          </button>
          
          <button
            v-if="['open', 'in_progress', 'submitted'].includes(ticket.status)"
            @click="modal = 'cancel'"
            :class="[
              'min-h-[40px] flex flex-1 items-center justify-center gap-1.5 rounded-md border border-red-200 px-3 py-1.5 text-xs text-red-600 hover:bg-red-50 dark:border-red-500/20 dark:text-red-400 dark:hover:bg-red-500/10 transition-all duration-200 sm:flex-none',
              actionPulse === 'cancel' ? 'animate-pulse motion-reduce:animate-none' : ''
            ]"
          >
            <XCircle :size="12" /> {{ t('ticket.detail.actions.cancel', 'Cancel') }}
          </button>
          
          <button
            v-if="ticket.status === 'submitted'"
            @click="openTicket"
            :class="[
              'min-h-[40px] flex flex-1 items-center justify-center gap-1.5 rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 transition-all duration-200 sm:flex-none',
              actionPulse === 'claim' ? 'animate-pulse motion-reduce:animate-none' : ''
            ]"
          >
            <User :size="12" /> {{ t('ticket.detail.actions.claim', 'Open & Start') }}
          </button>
          
          <!-- Not sure if 'open' state vs 'in_progress' is different for staff vs assignment. Based on your system 'submitted' is new. -->
          <button
            v-else-if="ticket.status === 'open'"
            @click="markInProgress"
            :class="[
              'min-h-[40px] flex flex-1 items-center justify-center gap-1.5 rounded-md border border-emerald-200 px-3 py-1.5 text-xs text-emerald-700 hover:bg-emerald-50 transition-all duration-200 sm:flex-none',
              actionPulse === 'progress' ? 'animate-pulse motion-reduce:animate-none' : ''
            ]"
          >
            <Clock :size="12" /> Start Work
          </button>
        </div>
      </div>

      <!-- Client Info -->
      <div class="bg-card border border-border rounded-lg p-4 mb-4">
        <SectionLabel tag="h3" mb="3">{{ t('workspace.clientInfo', 'Information') }}</SectionLabel>
        <div class="space-y-2">
          <div v-for="row in clientInfoRows" :key="row.labelKey" class="flex items-start gap-2">
            <span class="text-muted-foreground w-4 shrink-0 flex justify-center mt-0.5">
              <User v-if="row.icon === 'User'" :size="12" />
              <MessageSquare v-else-if="row.icon === 'MessageSquare'" :size="12" />
              <FileText v-else-if="row.icon === 'FileText'" :size="12" />
              <Building2 v-else-if="row.icon === 'Building2'" :size="12" />
              <Clock v-else-if="row.icon === 'Clock'" :size="12" />
            </span>
            <span class="text-xs font-medium text-muted-foreground w-24 shrink-0">{{ t(row.labelKey) }}</span>
            <span class="min-w-0 break-words text-xs text-foreground">{{ row.value || '—' }}</span>
          </div>
        </div>
      </div>

      <!-- Description -->
      <div class="bg-card border border-border rounded-lg p-4 mb-4">
        <SectionLabel tag="h3" mb="2">{{ t('workspace.description', 'Description') }}</SectionLabel>
        <p class="text-sm text-foreground leading-relaxed whitespace-pre-wrap">{{ ticket.description }}</p>
      </div>

      <!-- Attachments -->
      <div v-if="attachments.length > 0" class="bg-card border border-border rounded-lg p-4 mb-4">
        <SectionLabel tag="h3" mb="3">{{ t('workspace.attachments', 'Attachments', { count: attachments.length }) }}</SectionLabel>
        <div class="space-y-2">
          <div
            v-for="att in attachments"
            :key="att.id"
            class="flex min-w-0 items-center gap-2 px-3 py-2 border border-border rounded-md hover:bg-muted/30 transition-colors group"
          >
            <Paperclip :size="14" class="text-muted-foreground" />
            <div class="min-w-0 flex-1 flex flex-col">
              <span class="truncate text-sm font-medium text-foreground">{{ att.original_name }}</span>
              <span class="text-[10px] text-muted-foreground">{{ formatBytes(att.size_bytes) }}</span>
            </div>
            <button 
              @click="tickets.downloadAttachment(ticket.id, att.id, att.original_name)"
              class="p-1.5 text-muted-foreground hover:text-primary hover:bg-primary/10 rounded-md transition-colors opacity-0 group-hover:opacity-100 focus:opacity-100"
              title="Download"
            >
              <Download :size="14" />
            </button>
          </div>
        </div>
      </div>

      <!-- Timeline -->
      <div class="bg-card border border-border rounded-lg p-4">
        <SectionLabel tag="h3" mb="4">{{ t('workspace.timeline', 'Timeline') }}</SectionLabel>
        <div class="space-y-0">
          <div v-for="(event, i) in timelineEvents" :key="i" class="flex gap-3">
            <div class="flex flex-col items-center">
              <div
                :class="[
                  'w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-white shadow-sm',
                  timelineDotClass(event.type),
                ]"
                :style="{ fontSize: '10px' }"
              >
                {{ timelineDotLabel(event.type) }}
              </div>
              <div v-if="i < timelineEvents.length - 1" class="w-px flex-1 bg-border my-1 min-h-[16px]" />
            </div>
            <div class="pb-4 flex-1 min-w-0 pt-0.5">
              <div class="text-xs font-medium text-foreground">{{ event.actionKey }}</div>
              <div class="text-[10px] text-muted-foreground mt-0.5">{{ event.actor }} · {{ event.time }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Panel - Discussion -->
    <div v-if="ticket && !loading" class="flex h-[70dvh] min-h-[28rem] w-full shrink-0 flex-col overflow-hidden rounded-lg border border-border lg:h-auto lg:flex-1 lg:border-0">
      <div class="px-4 py-3 border-b border-border bg-card">
        <h3 class="font-medium text-sm text-foreground flex items-center gap-2">
          <MessageSquare :size="14" /> {{ t('workspace.discussionThread', 'Discussion Thread') }}
        </h3>
      </div>
      <TicketDiscussion
        class="flex-1 min-h-0"
        :comments="mappedComments"
        :is-closed="isDiscussionClosed"
        :closed-message="discussionClosedMessage"
        @submit-comment="submitWorkspaceComment"
      />
    </div>

    <!-- Transfer Modal -->
    <AnimatedTransition variant="scale" :duration="200">
    <div v-if="modal === 'transfer'" class="fixed inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-card border border-border rounded-xl w-full max-w-md shadow-2xl">
        <div class="flex items-center justify-between p-4 border-b border-border">
          <h3 class="font-semibold text-foreground">{{ t('workspace.transferModal.title', 'Transfer Ticket') }}</h3>
          <button @click="modal = null" class="text-muted-foreground hover:text-foreground p-1 rounded-md hover:bg-muted transition-colors"><X :size="16" /></button>
        </div>
        <div class="p-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-foreground mb-1.5">{{ t('workspace.transferModal.destinationLabel', 'Destination Office') }} <span class="text-red-500">*</span></label>
            <div class="relative">
              <select
                v-model="transferOffice"
                class="w-full border border-border rounded-lg px-3 py-2.5 text-sm text-foreground bg-input appearance-none pr-8 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
              >
                <option value="">{{ t('workspace.transferModal.selectPlaceholder', 'Select an office...') }}</option>
                <option v-for="o in offices.items" :key="o.id" :value="o.id">{{ o.name }}</option>
              </select>
              <ChevronDown :size="14" class="absolute right-3 top-3 text-muted-foreground pointer-events-none" />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-foreground mb-1.5">{{ t('workspace.transferModal.reasonLabel', 'Reason for Transfer') }} <span class="text-red-500">*</span></label>
            <textarea
              v-model="transferReason"
              :placeholder="t('workspace.transferModal.reasonPlaceholder', 'Why is this ticket being transferred?')"
              rows="4"
              class="w-full border border-border rounded-lg px-3 py-2 text-sm resize-none bg-input focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
            />
          </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-4 py-3 border-t border-border bg-muted/20">
          <button @click="modal = null" class="btn btn-ghost">{{ t('common.cancel', 'Cancel') }}</button>
          <button
            :disabled="!transferOffice || !transferReason || actionLoading"
            @click="submitTransfer"
            class="btn btn-primary min-w-[100px]"
          >
            {{ actionLoading ? '...' : t('workspace.transferModal.submit', 'Transfer') }}
          </button>
        </div>
      </div>
    </div>
    </AnimatedTransition>

    <!-- Resolve Modal -->
    <AnimatedTransition variant="scale" :duration="200">
    <div v-if="modal === 'resolve'" class="fixed inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-card border border-border rounded-xl w-full max-w-md shadow-2xl">
        <div class="flex items-center justify-between p-4 border-b border-border">
          <h3 class="font-semibold text-foreground">{{ t('workspace.resolveModal.title', 'Resolve Ticket') }}</h3>
          <button @click="modal = null" class="text-muted-foreground hover:text-foreground p-1 rounded-md hover:bg-muted transition-colors"><X :size="16" /></button>
        </div>
        <div class="p-4 space-y-4">
          <div>
            <label class="block text-sm font-medium text-foreground mb-1.5">{{ t('workspace.resolveModal.resolutionLabel', 'Resolution Details') }} <span class="text-red-500">*</span></label>
            <textarea
              v-model="resolutionNotes"
              :placeholder="t('workspace.resolveModal.resolutionPlaceholder', 'Explain how the issue was resolved...')"
              rows="4"
              class="w-full border border-border rounded-lg px-3 py-2 text-sm resize-none bg-input focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
            />
            <p class="text-[10px] text-muted-foreground mt-1">This note will be visible to the client.</p>
          </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-4 py-3 border-t border-border bg-muted/20">
          <button @click="modal = null" class="btn btn-ghost">{{ t('common.cancel', 'Cancel') }}</button>
          <button
            :disabled="!resolutionNotes || actionLoading"
            @click="submitResolve"
            class="btn btn-primary min-w-[100px]"
          >
            <CheckCircle2 :size="14" class="mr-1" />
            {{ actionLoading ? '...' : t('workspace.resolveModal.submit', 'Resolve Ticket') }}
          </button>
        </div>
      </div>
    </div>
    </AnimatedTransition>

    <!-- Cancel Modal -->
    <AnimatedTransition variant="scale" :duration="200">
    <div v-if="modal === 'cancel'" class="fixed inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-card border border-border rounded-xl w-full max-w-md shadow-2xl">
        <div class="flex items-center justify-between p-4 border-b border-border">
          <h3 class="font-semibold text-foreground">{{ t('workspace.cancelModal.title', 'Cancel Ticket') }}</h3>
          <button @click="modal = null" class="text-muted-foreground hover:text-foreground p-1 rounded-md hover:bg-muted transition-colors"><X :size="16" /></button>
        </div>
        <div class="p-4 space-y-4">
          <div class="flex items-start gap-3 p-3 bg-red-50 dark:bg-red-500/10 rounded-lg text-red-800 dark:text-red-200 text-sm mb-2">
            <AlertTriangle class="shrink-0 mt-0.5 text-red-600 dark:text-red-400" :size="16" />
            <p v-html="t('workspace.cancelModal.confirm', `Are you sure you want to cancel ticket <b>${ticket?.id}</b>? This cannot be undone.`)" />
          </div>
          <div>
            <label class="block text-sm font-medium text-foreground mb-1.5">{{ t('workspace.cancelModal.reasonLabel', 'Reason for Cancellation') }} <span class="text-red-500">*</span></label>
            <textarea
              v-model="cancelReason"
              :placeholder="t('workspace.cancelModal.reasonPlaceholder', 'Explain why this ticket is being cancelled...')"
              rows="3"
              class="w-full border border-border rounded-lg px-3 py-2 text-sm resize-none bg-input focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
            />
          </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-4 py-3 border-t border-border bg-muted/20">
          <button @click="modal = null" class="btn btn-ghost">{{ t('workspace.cancelModal.keep', 'Keep Ticket') }}</button>
          <button
            :disabled="!cancelReason || actionLoading"
            @click="submitCancel"
            class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 disabled:opacity-50 transition-colors flex items-center min-w-[100px] justify-center"
          >
            {{ actionLoading ? '...' : t('workspace.cancelModal.yes', 'Cancel Ticket') }}
          </button>
        </div>
      </div>
    </div>
    </AnimatedTransition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import TicketDiscussion from '@/components/TicketDiscussion.vue';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import {
  Clock, AlertTriangle, MessageSquare, Paperclip,
  ArrowRightLeft, CheckCircle2, XCircle, User,
  Building2, FileText, X, ChevronDown, Download
} from 'lucide-vue-next'
import { useI18n } from '@/composables/useI18n';
import { useTicketsStore } from '@/stores/tickets';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import api from '@/services/api';
import { formatDate } from '@/utils/format';

const props = defineProps({
  id: { type: String, required: true }
})

const { t } = useI18n();
const router = useRouter()
const ui = useUiStore()

const tickets = useTicketsStore()
const offices = useOfficesStore()
const auth = useAuthStore()

const loading = ref(true)
const actionLoading = ref(false)
const actionPulse = ref('') // 'claim' | 'progress' | 'transfer' | 'resolve' | 'cancel' | ''
const modal = ref(null)

const comments = ref([])
const attachments = ref([])

// Form state
const transferOffice = ref('')
const transferReason = ref('')
const resolutionNotes = ref('')
const cancelReason = ref('')

const ticket = computed(() => tickets.current)

onMounted(async () => {
  loading.value = true;
  try {
    await tickets.fetchTicket(props.id);
    
    const [commentsRes] = await Promise.all([
      api.get(`/tickets/${props.id}/comments`),
      offices.items.length === 0 ? offices.fetchOffices() : Promise.resolve()
    ]);
    
    comments.value = commentsRes.data.data || commentsRes.data || [];
    attachments.value = ticket.value?.attachments || [];
  } catch (e) {
    ui.toastError('Failed to load ticket workspace');
    router.push('/queue');
  } finally {
    loading.value = false;
  }
})

// Mapped client info table
const clientInfoRows = computed(() => {
  if (!ticket.value) return []
  return [
    { labelKey: 'workspace.clientFields.name',      value: ticket.value.client?.name,    icon: 'User' },
    { labelKey: 'workspace.clientFields.email',     value: ticket.value.client?.email,     icon: 'MessageSquare' },
    { labelKey: 'workspace.clientFields.office',    value: ticket.value.current_office?.name,    icon: 'Building2' },
    { labelKey: 'workspace.clientFields.service',   value: ticket.value.service?.name,   icon: 'FileText' },
    { labelKey: 'workspace.clientFields.submitted', value: formatDate(ticket.value.created_at), icon: 'Clock' },
    { labelKey: 'workspace.clientFields.claimedBy', value: ticket.value.assignment?.staff?.name || '—', icon: 'User' },
  ]
})

// Dynamic ARTA breach calculations
const breachPct = computed(() => {
  if (!ticket.value?.arta_metric) return 0;
  
  // Basic percentage visualizer based on metric. If breached, 100%.
  if (ticket.value.arta_metric.breached) return 100;
  
  // If there's an arbitrary max duration, e.g. 7 days. We just return a visual representation.
  // The actual days remaining is ticket.value.arta_metric.remaining_time.
  // For the visual bar, we'll invert it. Assuming 14 days standard for simplicity if not provided.
  const remaining = ticket.value.arta_metric.remaining_time || 0;
  const maxDays = ticket.value.service?.arta_classification === 'Highly Technical' ? 20 : 7;
  
  const pct = Math.max(0, Math.min(100, ((maxDays - remaining) / maxDays) * 100));
  return pct;
})

// Timeline mapping
const timelineEvents = computed(() => {
  if (!ticket.value) return []
  const events = []
  
  // Created
  events.push({
    type: 'created',
    actor: ticket.value.client?.name || 'Client',
    actionKey: 'Ticket Submitted',
    time: formatDate(ticket.value.created_at)
  })
  
  // Assigned
  if (ticket.value.assignment?.assigned_at) {
    events.push({
      type: 'in_progress',
      actor: ticket.value.assignment?.staff?.name || 'Staff',
      actionKey: 'Assigned / Claimed',
      time: formatDate(ticket.value.assignment.assigned_at)
    })
  }

  // Activity log (if loaded, otherwise fallback to ARTA warnings and resolution)
  if (ticket.value.activities && ticket.value.activities.length > 0) {
    ticket.value.activities.forEach(act => {
      events.push({
        type: 'update',
        actor: act.actor?.name || 'System',
        actionKey: act.action || 'Updated',
        time: formatDate(act.created_at)
      })
    })
  } else {
    // ARTA warnings/breaches
    if (ticket.value.arta_metric?.warned_at) {
      events.push({
        type: 'warning',
        actor: 'System',
        actionKey: 'ARTA Warning Issued',
        time: formatDate(ticket.value.arta_metric.warned_at)
      })
    }
    if (ticket.value.arta_metric?.breached) {
      events.push({
        type: 'alert',
        actor: 'System',
        actionKey: 'ARTA Deadline Breached',
        time: formatDate(ticket.value.arta_metric.due_date)
      })
    }
  }
  
  // Resolved
  if (ticket.value.resolved_at) {
    events.push({
      type: 'update',
      actor: ticket.value.assignment?.staff?.name || 'Staff',
      actionKey: 'Ticket Resolved',
      time: formatDate(ticket.value.resolved_at)
    })
  }
  
  // Closed
  if (ticket.value.closed_at) {
    events.push({
      type: 'update',
      actor: 'System',
      actionKey: 'Ticket Closed',
      time: formatDate(ticket.value.closed_at)
    })
  }

  // Sort by time
  events.sort((a, b) => new Date(a.time) - new Date(b.time));

  return events
})

// Comments mapping for TicketDiscussion
const mappedComments = computed(() => {
  return comments.value.map(c => ({
    id: c.id,
    author: c.user?.name || 'Unknown',
    role: c.user?.role === 'client' ? 'Client' : 'Staff',
    time: formatDate(c.created_at),
    text: c.body,
    isStaff: c.user?.role !== 'client'
  }))
})

const isDiscussionClosed = computed(() => !!discussionClosedMessage.value);

const discussionClosedMessage = computed(() => {
  if (!ticket.value) return '';
  
  if (['resolved', 'closed', 'cancelled'].includes(ticket.value.status)) {
    return t('workspace.discussionClosed', 'Discussion is closed for this ticket.');
  }
  
  if (auth.user?.role === 'office_admin') {
    return t('workspace.officeAdminReadOnly', 'Office Admins are read-only in ticket discussions.');
  }
  
  if (auth.user?.role === 'service_staff') {
    const isAssignedStaff = ticket.value.assignment?.staff_id === auth.user.id;
    if (isAssignedStaff) {
      if (['submitted', 'open'].includes(ticket.value.status)) {
        return t('workspace.staffMustAccept', 'You must accept the ticket before you can participate in the discussion.');
      }
    } else {
      return t('workspace.notAssigned', 'You cannot participate in the discussion of a ticket that is not assigned to you.');
    }
  }
  
  return '';
});

// Actions
const openTicket = async () => {
  actionPulse.value = 'claim'
  try {
    await tickets.openTicket(props.id)
    ui.toastSuccess('Ticket successfully opened')
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to open ticket')
  } finally {
    actionPulse.value = ''
  }
}

const markInProgress = async () => {
  actionPulse.value = 'progress'
  try {
    await tickets.markInProgress(props.id)
    ui.toastSuccess('Ticket moved to in progress')
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to start work on ticket')
  } finally {
    actionPulse.value = ''
  }
}

const submitTransfer = async () => {
  if (!transferOffice.value || !transferReason.value) return;
  actionLoading.value = true;
  try {
    await tickets.transferTicket(props.id, transferOffice.value, transferReason.value)
    ui.toastSuccess('Ticket transferred successfully')
    modal.value = null
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to transfer ticket')
  } finally {
    actionLoading.value = false;
  }
}

const submitResolve = async () => {
  if (!resolutionNotes.value) return;
  actionLoading.value = true;
  try {
    await tickets.resolveTicket(props.id, resolutionNotes.value)
    ui.toastSuccess('Ticket marked as resolved')
    modal.value = null
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to resolve ticket')
  } finally {
    actionLoading.value = false;
  }
}

const submitCancel = async () => {
  if (!cancelReason.value) return;
  actionLoading.value = true;
  try {
    await tickets.cancelTicket(props.id, cancelReason.value)
    ui.toastSuccess('Ticket cancelled')
    modal.value = null
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to cancel ticket')
  } finally {
    actionLoading.value = false;
  }
}

const submitWorkspaceComment = async (text) => {
  if (!text) return;
  try {
    await tickets.addComment(props.id, text)
    // Refresh comments
    const res = await api.get(`/tickets/${props.id}/comments`)
    comments.value = res.data.data || res.data || []
  } catch(e) {
    ui.toastError(tickets.error || 'Failed to post comment')
  }
}

function timelineDotClass(type) {
  if (type === 'created') return 'bg-blue-500'
  if (type === 'in_progress') return 'bg-primary'
  if (type === 'warning') return 'bg-amber-500'
  if (type === 'alert') return 'bg-red-500'
  return 'bg-gray-400'
}

function timelineDotLabel(type) {
  if (type === 'created') return '+'
  if (type === 'in_progress') return 'C'
  if (type === 'warning') return '!'
  if (type === 'alert') return '!!'
  return '•'
}

function formatBytes(bytes, decimals = 2) {
  if (!+bytes) return '0 Bytes'
  const k = 1024
  const dm = decimals < 0 ? 0 : decimals
  const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`
}

const statusLabel = computed(() => {
  if (!ticket.value?.status) return ''
  const key = ticket.value.status.replaceAll('-', '_')
  return t(`status.${key}`, ticket.value.status.toUpperCase())
})
</script>
