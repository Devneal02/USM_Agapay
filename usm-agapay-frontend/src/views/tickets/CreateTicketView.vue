<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('ticket.create.kicker')"
      :title="t('ticket.create.title')"
      :subtitle="t('ticket.create.subtitle')"
    >
      <template #actions>
        <RouterLink to="/tickets" class="btn btn-ghost">
          <ArrowLeft :size="16" aria-hidden="true" />
          {{ t('ticket.create.myTickets') }}
        </RouterLink>
      </template>
    </AppPageHeader>

    <div v-if="isChecking" class="flex justify-center p-6">
      <Loader2 :size="32" class="animate-spin text-muted-foreground" aria-hidden="true" />
    </div>

    <div v-else-if="!canCreateCheck.allowed" class="mx-auto mt-4 max-w-2xl">
      <EmptyState
        :title="t('ticket.create.notAllowed')"
        :description="canCreateCheck.reason"
      >
        <template #icon><AlertCircle :size="32" class="text-red-500" aria-hidden="true" /></template>
        <template #actions>
          <RouterLink to="/tickets" class="btn btn-primary mt-4">{{ t('ticket.create.goToMyTickets') }}</RouterLink>
        </template>
      </EmptyState>
    </div>

    <form v-if="canCreateCheck.allowed" class="split-grid" @submit.prevent="submit" @paste="handlePaste">
      <div
        v-if="spamWarning"
        class="mb-3 flex items-start gap-2 rounded-md border border-amber-300 bg-amber-50 p-2 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200"
        role="status"
      >
        <AlertTriangle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>
          {{ t('ticket.create.spamWarning', { score: spamWarning }) }}
        </span>
      </div>

      <div class="space-y-3">
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">{{ t('ticket.create.sections.service') }}</h2>
          </div>

          <div class="panel-body space-y-3">
            <FeedbackInput
              :label="t('ticket.create.fields.searchServices')"
              input-id="service-search"
              :state="errors.service ? 'error' : 'idle'"
              :error="errors.service"
              :hint="t('ticket.create.fields.serviceHint')"
            >
              <template #default="{ inputId }">
                <div class="relative">
                  <Search
                    :size="16"
                    class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                  />
                  <input
                    :id="inputId"
                    v-model.trim="serviceSearch"
                    type="search"
                    class="input pl-9"
                    :placeholder="t('ticket.create.fields.serviceSearchPlaceholder')"
                    autocomplete="off"
                  >
                </div>
              </template>
            </FeedbackInput>

            <div v-if="services.loading" class="text-sm text-muted-foreground">
              {{ t('ticket.create.fields.loadingServices') }}
            </div>

            <div v-else-if="services.items.length">
              <!-- Office filter chips -->
              <div v-if="availableOffices.length > 1" class="flex flex-wrap gap-1.5 mb-3">
                <button
                  v-for="office in availableOffices"
                  :key="office.id ?? office.name"
                  type="button"
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium transition-all duration-150',
                    selectedOffice === office.name
                      ? 'border-primary bg-primary/10 text-primary shadow-sm'
                      : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground',
                  ]"
                  @click="selectedOffice = selectedOffice === office.name ? null : office.name"
                >
                  <Building2 :size="12" aria-hidden="true" />
                  {{ office.name }}
                </button>
              </div>

              <p v-if="!searchActive" class="text-[11px] text-muted-foreground mb-2">
                {{ t('ticket.create.fields.showingOf', { shown: displayedServices.length, total: filteredServices.length }) }}<span v-if="filteredServices.length > displayedServices.length">{{ t('ticket.create.fields.typeToFilter') }}</span>
              </p>

              <div class="space-y-2">
                <button
                  v-for="service in displayedServices"
                  :key="service.id"
                  type="button"
                  :class="[
                    'w-full flex items-start gap-3 rounded-lg border p-3 text-left transition-all duration-150',
                    selectedService?.id === service.id
                      ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                      : 'border-border bg-card hover:border-primary/30 hover:bg-muted/40',
                  ]"
                  @click="selectedService = service"
                >
                  <span
                    :class="[
                      'mt-0.5 shrink-0 w-8 h-8 rounded-md flex items-center justify-center transition-colors',
                      selectedService?.id === service.id
                        ? 'bg-primary/15 text-primary'
                        : 'bg-muted text-muted-foreground',
                    ]"
                  >
                    <Ticket :size="14" />
                  </span>
                  <div class="flex-1 min-w-0">
                    <span class="block font-semibold text-sm text-foreground leading-tight">{{ service.name }}</span>
                    <span class="block mt-0.5 text-xs text-muted-foreground line-clamp-2 text-pretty">
                      {{ service.description || t('ticket.create.fields.noDescription') }}
                    </span>
                    <span v-if="service.office?.name && !selectedOffice" class="mt-1 inline-flex items-center gap-1 text-[10px] text-muted-foreground/70">
                      <Building2 :size="10" aria-hidden="true" />
                      {{ service.office.name }}
                    </span>
                  </div>
                  <span v-if="selectedService?.id === service.id" class="mt-1 shrink-0 w-5 h-5 rounded-full bg-primary flex items-center justify-center">
                    <Check :size="12" class="text-primary-foreground" />
                  </span>
                </button>

                <EmptyState
                  v-if="searchActive && filteredServices.length === 0"
                  :title="t('ticket.create.fields.noMatchTitle')"
                  :description="selectedOffice ? t('ticket.create.fields.noMatchDescFiltered', { office: selectedOffice }) : t('ticket.create.fields.noMatchDesc')"
                >
                  <template #icon><Search :size="22" /></template>
                  <template #actions>
                    <button
                      type="button"
                      class="btn btn-ghost mt-2"
                      @click="serviceSearch = ''; selectedOffice = null"
                    >
                      {{ t('ticket.create.fields.clearFilters') }}
                    </button>
                  </template>
                </EmptyState>
              </div>
            </div>
          </div>
        </section>

        <div
          v-if="selectedOfficeClosed"
          class="warning-strip !py-2 !px-3 !text-xs"
          role="alert"
        >
          <Clock :size="16" aria-hidden="true" />
          <span>{{ t('ticket.create.officeClosed', { office: officeClosedName, open: officeOpenTime, close: officeCloseTime }) }}</span>
        </div>

        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">{{ t('ticket.create.sections.details') }}</h2>
          </div>

          <div class="panel-body space-y-3">
            <FeedbackInput
              :label="t('ticket.create.fields.title')"
              input-id="ticket-title"
              :state="errors.title ? 'error' : 'idle'"
              :error="errors.title"
            >
              <template #default>
                <input
                  id="ticket-title"
                  v-model.trim="form.title"
                  type="text"
                  class="input"
                  maxlength="255"
                  :placeholder="t('ticket.create.fields.titlePlaceholder')"
                >
              </template>
            </FeedbackInput>

            <FeedbackInput
              :label="t('ticket.create.fields.description')"
              input-id="ticket-description"
              :state="errors.description ? 'error' : 'idle'"
              :error="errors.description"
              :hint="t('ticket.create.fields.charactersCount', { count: form.description.length })"
            >
              <template #default>
                <textarea
                  id="ticket-description"
                  v-model.trim="form.description"
                  class="textarea"
                  maxlength="5000"
                  :placeholder="t('ticket.create.fields.descriptionPlaceholder')"
                />
              </template>
            </FeedbackInput>
          </div>
        </section>

        <section v-can="'tickets.add.attachments'" class="panel">
          <div class="panel-header">
            <h2 class="panel-title">{{ t('ticket.create.sections.attachments') }}</h2>
            <span class="text-xs text-muted-foreground">{{ t('ticket.create.attachments.allowedTypes') }}</span>
          </div>

          <div class="panel-body space-y-2">
            <DragDropZone
              v-model="dropZoneFiles"
              :prompt="t('ticket.create.attachments.dropPrompt')"
              accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
              :multiple="true"
              :max-size="10 * 1024 * 1024"
              @files-dropped="onFilesDropped"
              @file-removed="onFileRemoved"
            >
              <template #hint>
                {{ t('ticket.create.attachments.dropHint') }}
              </template>
            </DragDropZone>

            <p v-if="errors.files" class="mt-1 text-sm font-medium text-destructive">{{ errors.files }}</p>
          </div>
        </section>
      </div>

      <aside class="space-y-3">
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">{{ t('ticket.create.review.review') }}</h2>
          </div>

          <div class="panel-body space-y-3">
            <div v-if="selectedService" class="space-y-3">
              <div>
                <p class="text-xs font-semibold text-muted-foreground mb-0.5">{{ t('ticket.create.review.selectedService') }}</p>
                <p class="text-sm font-semibold text-foreground">{{ selectedService.name }}</p>
                <p class="text-xs text-muted-foreground mt-0.5">{{ selectedService.office?.name }}</p>
              </div>


             </div>

               <div v-else class="info-strip">
                 <Info :size="18" aria-hidden="true" />
                 <span>{{ t('ticket.create.review.selectServiceFirst') }}</span>
               </div>

             <div v-if="submitError" class="error-strip" role="alert">
               <AlertCircle :size="18" aria-hidden="true" />
               <span>{{ submitError }}</span>
             </div>

              <button
                type="submit"
                class="btn btn-primary w-full"
                :class="{ 'animate-pulse motion-reduce:animate-none': submitSuccess }"
                :disabled="tickets.loading || selectedOfficeClosed"
              >
                 <Loader2 v-if="tickets.loading" :size="16" class="animate-spin" aria-hidden="true" />
                 <Send v-else :size="16" aria-hidden="true" />
                 {{ t('ticket.create.review.submit') }}
               </button>
           </div>
         </section>

          <section class="warning-strip !py-3 !px-4 !text-sm mt-3">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ t('ticket.create.warning.onlyOneActive') }}</span>
         </section>
       </aside>
     </form>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Info,
    Loader2,
    Search,
    Send,
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import DragDropZone from '@/components/animations/DragDropZone.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useOfficesStore } from '@/stores/offices';
import { useServicesStore } from '@/stores/services';
import { useTicketsStore } from '@/stores/tickets';
import { useUiStore } from '@/stores/ui';
import { useAuthStore } from '@/stores/auth';
import { useI18n } from '@/composables/useI18n';
import { parseTime } from '@/composables/useARTACountdown';
import { apiErrorMessage } from '@/utils/format';

const router = useRouter();
const services = useServicesStore();
const tickets = useTicketsStore();
const offices = useOfficesStore();
const ui = useUiStore();
const auth = useAuthStore();
const { t } = useI18n();

const canAttach = computed(() => auth.hasPermission('tickets.add.attachments'));

// Surfaces the X-Spam-Warning header emitted by the SpamGuard
// middleware when the composite score is in the 20-39 warning tier.
const spamWarning = ref(null);

const serviceSearch = ref('');
const selectedService = ref(null);
const selectedOffice = ref(null);  // null = "All offices"

// Unique offices extracted from loaded services (for filter chips)
const availableOffices = computed(() => {
    const seen = new Map();
    for (const s of services.items) {
        const name = s.office?.name;
        if (name && !seen.has(name)) seen.set(name, s.office);
    }
    return Array.from(seen.values()).sort((a, b) =>
        (a.name || '').localeCompare(b.name || '')
    );
});

// Client-side filter: combines office chip + text search
const filteredServices = computed(() => {
    const q = serviceSearch.value.trim().toLowerCase();
    return services.items.filter((s) => {
        if (selectedOffice.value && s.office?.name !== selectedOffice.value) return false;
        if (q) {
            const hay = `${s.name} ${s.description ?? ''} ${s.office?.name ?? ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

// Search becomes "active" once the user has typed enough for intent.
// While inactive, we cap the visible list to keep the form scannable.
const DEFAULT_VISIBLE = 8;
const searchActive = computed(() => serviceSearch.value.trim().length >= 2);

const displayedServices = computed(() => {
    if (searchActive.value) return filteredServices.value;
    return filteredServices.value.slice(0, DEFAULT_VISIBLE);
});

const DRAFT_KEY = `agapay_ticket_draft_${auth.user?.id ?? 'anon'}`;

// DragDropZone managed list
const dropZoneFiles = ref([]);

const submitSuccess = ref(false);
const submitError = ref('');
const errors = reactive({ files: '', title: '', description: '', service: '' });
const form = reactive({
    title: '',
    description: '',
});

let searchTimer = null;

const isChecking = ref(true);
const canCreateCheck = ref({ allowed: true, reason: null });
const selectedOfficeClosed = ref(false);
const officeClosedName = ref('');
const officeOpenTime = ref('');
const officeCloseTime = ref('');

function formatTime12(str) {
    if (!str) return ''
    const parts = str.split(':')
    if (parts.length < 2) return str
    let h = parseInt(parts[0], 10)
    const m = parts[1]
    const ampm = h >= 12 ? 'PM' : 'AM'
    if (h > 12) h -= 12
    else if (h === 0) h = 12
    return `${h}:${m} ${ampm}`
}

watch(selectedService, async (svc) => {
    selectedOfficeClosed.value = false;
    officeClosedName.value = '';
    officeOpenTime.value = '';
    officeCloseTime.value = '';
    if (!svc?.office_id) return
    const offId = svc.office_id
    if (!offices.items.find(o => o.id === offId)) {
        try { await offices.fetchOffice(offId) } catch { return }
    }
    const office = offices.items.find(o => o.id === offId)
    const schedule = office?.schedules
    if (!schedule || !Array.isArray(schedule) || schedule.length === 0) return
    const now = new Date()
    const ph = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Manila' }))
    const day = ph.getDay()
    const minutes = ph.getHours() * 60 + ph.getMinutes()
    const daySch = schedule.find(s => s.day_of_week === day)
    if (!daySch || daySch.is_closed) {
        selectedOfficeClosed.value = true
        officeClosedName.value = office?.name ?? ''
        officeOpenTime.value = formatTime12(daySch?.open_time ?? '')
        officeCloseTime.value = formatTime12(daySch?.close_time ?? '')
        return
    }
    const open = parseTime(daySch.open_time)
    const close = parseTime(daySch.close_time)
    if (minutes < open || minutes >= close) {
        selectedOfficeClosed.value = true
        officeClosedName.value = office?.name ?? ''
        officeOpenTime.value = formatTime12(daySch.open_time ?? '')
        officeCloseTime.value = formatTime12(daySch.close_time ?? '')
    }
})

watch(serviceSearch, () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        loadServices();
    }, 250);
});

onMounted(async () => {
    canCreateCheck.value = await tickets.checkCanCreate();
    isChecking.value = false;
    if (canCreateCheck.value.allowed) {
        try {
            const draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY));
            if (draft) {
                form.title = draft.title || '';
                form.description = draft.description || '';
                serviceSearch.value = draft.serviceSearch || '';
                if (draft.selectedService) selectedService.value = draft.selectedService;
            }
        } catch {
            // Ignore parse errors
        }
        loadServices();
    }
});

watch(
    [form, selectedService, serviceSearch],
    () => {
        sessionStorage.setItem(DRAFT_KEY, JSON.stringify({
            title: form.title,
            description: form.description,
            serviceSearch: serviceSearch.value,
            selectedService: selectedService.value,
        }));
    },
    { deep: true }
);

async function loadServices() {
    try {
        const params = { per_page: 50 };
        if (serviceSearch.value.trim()) {
            params.q = serviceSearch.value.trim();
        }
        await services.fetchServices(params);
    } catch {
        // Store exposes the error near the service list.
    }
}

function onFilesDropped(items) {
    // Handled by DragDropZone v-model automatically
}

function onFileRemoved(id) {
    // Handled by DragDropZone v-model automatically
}

function handlePaste(event) {
    const target = event.target;
    if (!event?.clipboardData?.files?.length) return;
    if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) return;
    if (!canAttach.value) return;
    event.preventDefault();
    const scrollY = window.scrollY;
    const incoming = Array.from(event.clipboardData.files);
    const stamped = incoming.map((f) => ({
        id: `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`,
        name: f.name,
        size: f.size,
        type: f.type,
        raw: f,
    }));
    requestAnimationFrame(() => {
        dropZoneFiles.value = [...dropZoneFiles.value, ...stamped];
        requestAnimationFrame(() => {
            window.scrollTo({ top: scrollY, behavior: 'instant' });
        });
    });
}

async function submit() {
    errors.files = '';
    errors.title = '';
    errors.description = '';
    errors.service = '';
    submitError.value = '';
    spamWarning.value = null;

    let hasErrors = false;

    if (!selectedService.value) {
        errors.service = t('ticket.create.fields.selectService');
        ui.toastError(errors.service);
        hasErrors = true;
    }

    if (form.title.trim().length < 5) {
        errors.title = t('ticket.create.fields.titleRequired');
        ui.toastError(errors.title);
        hasErrors = true;
    }

    if (form.description.trim().length < 10) {
        errors.description = t('ticket.create.fields.descriptionRequired');
        ui.toastError(errors.description);
        hasErrors = true;
    }

    // Attachments are optional. We only validate the per-file size
    // (10 MB) when at least one file is uploaded; missing files are
    // accepted and the ticket can be created with no attachments.
    if (canAttach.value) {
        const oversized = dropZoneFiles.value.find((file) => file.size > 10 * 1024 * 1024);
        if (oversized) {
            errors.files = t('ticket.create.attachments.oversize', { name: oversized.name });
            ui.toastError(errors.files);
            hasErrors = true;
        }
    }

    if (hasErrors) return;

    try {
        const rawFiles = dropZoneFiles.value.map(f => f.raw);
        let payload;
        if (rawFiles.length > 0) {
            payload = new FormData();
            payload.append('service_id', selectedService.value.id);
            payload.append('title', form.title);
            payload.append('description', form.description);
            rawFiles.forEach((file) => payload.append('files[]', file));
        } else {
            payload = {
                service_id: selectedService.value.id,
                title: form.title,
                description: form.description,
            };
        }

        const ticket = await tickets.createTicket(payload);
        ui.toastSuccess(t('ticket.create.review.submitSuccess'));

        // Capture the spam warning header (if any) so the banner
        // above the form can show it for the rest of the session.
        const warning = ticket?.__response?.headers?.['x-spam-warning'];
        if (warning) {
            const score = String(warning).match(/score=(\d+)/);
            spamWarning.value = score ? Number(score[1]) : String(warning);
        }

        // Trigger the success pulse briefly before navigation
        submitSuccess.value = true;
        sessionStorage.removeItem(DRAFT_KEY);
        setTimeout(async () => {
            await router.push(`/tickets/${ticket.id}`);
        }, 350);
    } catch (err) {
        submitError.value = apiErrorMessage(err, t('ticket.create.review.submitFailed'));
        submitSuccess.value = false;
        ui.toastError(submitError.value);
    }
}
</script>
