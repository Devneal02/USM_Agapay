<template>
  <div class="app-page">
    <div v-if="isChecking || services.loading" class="flex flex-col items-center justify-center min-h-[60vh] gap-4">
      <Loader2 :size="40" class="animate-spin text-primary/60" aria-hidden="true" />
      <p class="text-sm font-medium text-muted-foreground animate-pulse">{{ t('ticket.create.fields.loadingServices') }}</p>
    </div>

    <template v-else>
      <AppPageHeader
        :kicker="t('ticket.create.kicker')"
        :title="t('ticket.create.title')"
        :subtitle="t('ticket.create.subtitle')"
      >
      </AppPageHeader>

      <div v-if="!canCreateCheck.allowed" class="mx-auto mt-4 max-w-2xl">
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

      <form v-else class="mt-6 w-full flex flex-col bg-card border border-border rounded-xl shadow-sm" @submit.prevent="submit" @paste="handlePaste">
      <!-- Top Alert -->
      <div
        v-if="spamWarning"
        class="flex items-start gap-2 border-b border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200"
        role="status"
      >
        <AlertTriangle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>
          {{ t('ticket.create.spamWarning', { score: spamWarning }) }}
        </span>
      </div>

      <!-- Horizontal Stepper -->
      <div class="px-6 py-6 border-b bg-transparent">
        <div class="flex items-start justify-between relative max-w-2xl mx-auto">
          <!-- Background Line -->
          <div class="absolute left-0 top-4 -translate-y-1/2 w-full h-1 bg-muted rounded-full"></div>
          <!-- Progress Line -->
          <div class="absolute left-0 top-4 -translate-y-1/2 h-1 bg-primary rounded-full transition-all duration-300" :style="{ width: `${(currentStep - 1) * 33.3333}%` }"></div>

          <!-- Steps -->
          <div v-for="step in 4" :key="step" class="relative z-10 flex flex-col items-center gap-3 w-16 -ml-4 first:ml-0 last:-mr-4">
            <div 
              class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold transition-all duration-300 ring-4 ring-card"
              :class="currentStep > step ? 'bg-primary text-primary-foreground' : currentStep === step ? 'bg-primary text-primary-foreground' : 'bg-background border-2 border-border text-muted-foreground'"
            >
              <Check v-if="currentStep > step" :size="16" stroke-width="3" />
              <span v-else>{{ step }}</span>
            </div>
            <span class="text-xs font-medium text-center" :class="currentStep === step ? 'text-foreground font-semibold' : currentStep > step ? 'text-foreground' : 'text-muted-foreground'">
              {{ [t('ticket.create.sections.service'), 'Details', t('ticket.create.sections.attachments'), t('ticket.create.review.review')][step - 1] }}
            </span>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="p-6 md:p-8 flex-1 min-h-[400px]">
        
        <!-- Step 1: Select Service -->
        <div v-if="currentStep === 1" class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-300">
          <div>
            <h2 class="text-xl font-semibold mb-1">{{ t('ticket.create.sections.service') }}</h2>
            <p class="text-sm text-muted-foreground">Select the office and service for your request.</p>
          </div>

          <FeedbackInput
            :label="t('ticket.create.fields.searchServices')"
            input-id="service-search"
            :state="errors.service ? 'error' : 'idle'"
            :error="errors.service"
            :hint="t('ticket.create.fields.serviceHint')"
          >
            <template #default="{ inputId }">
              <div class="relative max-w-md">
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

          <div v-if="services.items.length" class="space-y-4">
            <!-- Office filter chips -->
            <div v-if="availableOffices.length > 1" class="flex flex-wrap gap-2">
              <button
                v-for="office in availableOffices"
                :key="office.id ?? office.name"
                type="button"
                :class="[
                  'inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-sm font-medium transition-all duration-150',
                  selectedOffice === office.name
                    ? 'border-primary bg-primary/10 text-primary shadow-sm ring-1 ring-primary/30'
                    : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground',
                ]"
                @click="selectedOffice = selectedOffice === office.name ? null : office.name"
              >
                <Building2 :size="14" aria-hidden="true" />
                {{ office.name }}
              </button>
            </div>

            <p v-if="!searchActive" class="text-xs text-muted-foreground mb-2">
              {{ t('ticket.create.fields.showingOf', { shown: displayedServices.length, total: filteredServices.length }) }}<span v-if="filteredServices.length > displayedServices.length">{{ t('ticket.create.fields.typeToFilter') }}</span>
            </p>
            <div v-if="searchActive && matchingOffices.length > 0" class="mb-6">
              <h3 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-3">{{ t('ticket.create.fields.matchingOffices', 'Offices') }}</h3>
              <div class="grid gap-3 sm:grid-cols-2">
                <button
                  v-for="office in matchingOffices"
                  :key="office.id ?? office.name"
                  type="button"
                  class="w-full flex items-center gap-3 rounded-xl border border-border bg-card p-4 text-left transition-all duration-200 hover:border-primary/40 hover:bg-primary/5 hover:shadow-sm group"
                  @click="selectedOffice = office.name; serviceSearch = ''"
                >
                  <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                    <Building2 :size="18" aria-hidden="true" />
                  </div>
                  <div class="flex-1 min-w-0 pr-2">
                    <span class="block font-semibold text-sm text-foreground truncate group-hover:text-primary transition-colors">{{ office.name }}</span>
                    <span v-if="office.code" class="block text-xs text-muted-foreground truncate mt-0.5">{{ office.code }}</span>
                  </div>
                  <ChevronRight :size="16" class="text-muted-foreground/40 group-hover:text-primary/60 transition-colors" />
                </button>
              </div>
            </div>

            <div v-if="searchActive && filteredServices.length > 0" class="mb-3">
              <h3 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">{{ t('ticket.create.fields.matchingServices', 'Services') }}</h3>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
              <button
                v-for="service in displayedServices"
                :key="service.id"
                type="button"
                :class="[
                  'w-full flex items-start gap-3 rounded-xl border p-4 text-left transition-all duration-200 relative overflow-hidden group',
                  selectedService?.id === service.id
                    ? 'border-primary bg-primary/5 ring-1 ring-primary shadow-sm'
                    : 'border-border bg-card hover:border-primary/40 hover:bg-muted/40 hover:shadow-sm',
                ]"
                @click="selectedService = service"
              >
                <div class="flex-1 min-w-0 pr-6">
                  <span class="block font-semibold text-base text-foreground mb-1">{{ service.name }}</span>
                  <span class="block text-xs text-muted-foreground line-clamp-2 text-pretty">
                    {{ service.description || t('ticket.create.fields.noDescription') }}
                  </span>
                  <span v-if="service.office?.name && !selectedOffice" class="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground/80 bg-muted/50 px-2 py-0.5 rounded">
                    <Building2 :size="12" aria-hidden="true" />
                    {{ service.office.name }}
                  </span>
                </div>
                
                <div v-if="selectedService?.id === service.id" class="absolute top-4 right-4 text-primary">
                  <CheckCircle2 :size="20" class="fill-primary/20" />
                </div>
              </button>

              <div class="col-span-full">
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
          
          <div
            v-if="selectedOfficeClosed"
            class="warning-strip !py-2 !px-3 !text-xs mt-4"
            role="alert"
          >
            <Clock :size="16" aria-hidden="true" />
            <span>{{ t('ticket.create.officeClosed', { office: officeClosedName, open: officeOpenTime, close: officeCloseTime }) }}</span>
          </div>
        </div>

        <!-- Step 2: Describe Issue -->
        <div v-else-if="currentStep === 2" class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-300">
          <div>
            <h2 class="text-xl font-semibold mb-1">Details</h2>
            <p class="text-sm text-muted-foreground">Provide a clear title and detailed description of your request.</p>
          </div>

          <div class="space-y-5 w-full">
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
                  class="input text-lg py-2.5"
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
            >
              <template #default>
                <textarea
                  id="ticket-description"
                  v-model.trim="form.description"
                  class="input min-h-[200px] resize-y text-lg py-2.5"
                  maxlength="5000"
                  :placeholder="t('ticket.create.fields.descriptionPlaceholder')"
                />
                <div class="flex justify-between items-center mt-1.5">
                   <div class="flex gap-2 text-xs"></div>
                   <div class="text-xs font-medium" :class="form.description.length > 4900 ? 'text-destructive' : 'text-muted-foreground'">
                     {{ form.description.length }} / 5000
                   </div>
                </div>
              </template>
            </FeedbackInput>
          </div>
        </div>

        <!-- Step 3: Attachments -->
        <div v-else-if="currentStep === 3" class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-300">
          <div>
            <h2 class="text-xl font-semibold mb-1">{{ t('ticket.create.sections.attachments') }}</h2>
            <p class="text-sm text-muted-foreground">Upload screenshots or documents related to your request.</p>
          </div>

          <div v-if="!canAttach" class="max-w-2xl">
            <div class="info-strip">
              <Info :size="18" aria-hidden="true" />
              <span>You do not have permission to attach files.</span>
            </div>
          </div>
          <div v-else class="space-y-3 w-full">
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
                {{ t('ticket.create.attachments.dropHint') }}<br>
                {{ t('ticket.create.attachments.allowedTypes') }}
              </template>
            </DragDropZone>

            <p v-if="errors.files" class="mt-1 text-sm font-medium text-destructive">{{ errors.files }}</p>
          </div>
        </div>

        <!-- Step 4: Review & Submit -->
        <div v-else-if="currentStep === 4" class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-300">
          <div>
            <h2 class="text-xl font-semibold mb-1">{{ t('ticket.create.review.review') }}</h2>
            <p class="text-sm text-muted-foreground">Double-check your ticket details before submitting.</p>
          </div>

          <div class="space-y-6 w-full">
            <div class="border rounded-xl overflow-hidden bg-card shadow-sm divide-y">
              <!-- Review Service -->
              <div class="p-5 sm:p-6 relative group flex items-start gap-4 md:gap-5 transition-colors hover:bg-muted/30">
                <div class="mt-1 shrink-0 bg-primary/10 p-2.5 rounded-xl text-primary">
                  <Briefcase :size="20" aria-hidden="true" />
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                      <h3 class="text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Service</h3>
                      <p class="font-medium text-foreground text-base truncate">{{ selectedService?.name }}</p>
                      <p class="text-sm text-muted-foreground mt-0.5 truncate">{{ selectedService?.office?.name }}</p>
                    </div>
                    <button @click="goToStep(1)" type="button" class="text-xs font-semibold text-primary hover:underline focus:underline opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap mt-1">Edit</button>
                  </div>
                </div>
              </div>

              <!-- Review Details -->
              <div class="p-5 sm:p-6 relative group flex items-start gap-4 md:gap-5 transition-colors hover:bg-muted/30">
                <div class="mt-1 shrink-0 bg-primary/10 p-2.5 rounded-xl text-primary">
                  <FileText :size="20" aria-hidden="true" />
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                      <h3 class="text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-1.5">Details</h3>
                      <p class="font-medium text-foreground text-lg mb-2">{{ form.title }}</p>
                      <p class="text-sm text-muted-foreground whitespace-pre-wrap leading-relaxed">{{ form.description }}</p>
                    </div>
                    <button @click="goToStep(2)" type="button" class="text-xs font-semibold text-primary hover:underline focus:underline opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap mt-1">Edit</button>
                  </div>
                </div>
              </div>

              <!-- Review Attachments -->
              <div v-if="dropZoneFiles.length > 0" class="p-5 sm:p-6 relative group flex items-start gap-4 md:gap-5 transition-colors hover:bg-muted/30">
                <div class="mt-1 shrink-0 bg-primary/10 p-2.5 rounded-xl text-primary">
                  <Paperclip :size="20" aria-hidden="true" />
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                      <h3 class="text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-3">Attachments</h3>
                      <ul class="space-y-3 w-full">
                        <li v-for="file in dropZoneFiles" :key="file.id" class="rounded-lg border overflow-hidden bg-background/50">
                          <!-- Image preview -->
                          <div v-if="file.type?.startsWith('image/') && file.raw" class="relative aspect-video bg-white dark:bg-zinc-900 flex items-center justify-center overflow-hidden">
                            <img :src="URL.createObjectURL(file.raw)" class="w-full h-full object-contain" alt="" />
                          </div>
                          <!-- PDF/DOCX thumbnail preview -->
                          <div v-else-if="isDocumentFile(file)" class="relative aspect-video bg-white dark:bg-zinc-900 flex items-center justify-center overflow-hidden">
                            <FileThumbnail
                              :file="file.raw"
                              :mime-type="file.type"
                              :file-name="file.name"
                              :width="280"
                              :height="200"
                              class="w-full h-full"
                            />
                            <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent px-3 py-2 flex items-center justify-between">
                              <p class="text-xs font-medium text-white truncate">{{ file.name }}</p>
                              <span class="text-[10px] text-white/70 shrink-0 ml-2">{{ (file.size / 1024 / 1024).toFixed(2) }} MB</span>
                            </div>
                          </div>
                          <!-- XLSX fallback -->
                          <div v-else-if="file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' || file.name?.endsWith('.xlsx') || file.name?.endsWith('.xls')" class="flex items-center gap-3 p-3.5">
                            <div class="shrink-0 w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center shadow-sm">
                              <FileText :size="20" />
                            </div>
                            <div class="flex-1 min-w-0">
                              <p class="text-sm font-medium text-foreground truncate">{{ file.name }}</p>
                              <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">XLSX · {{ (file.size / 1024 / 1024).toFixed(2) }} MB</p>
                            </div>
                          </div>
                          <!-- Fallback -->
                          <div v-else class="flex items-center gap-3 p-3.5">
                            <File :size="18" class="text-muted-foreground shrink-0" />
                            <span class="truncate font-medium flex-1 text-sm text-foreground">{{ file.name }}</span>
                            <span class="text-xs text-muted-foreground font-medium shrink-0 bg-muted px-2 py-1 rounded-md">{{(file.size / 1024 / 1024).toFixed(2)}} MB</span>
                          </div>
                        </li>
                      </ul>
                    </div>
                    <button @click="goToStep(3)" type="button" class="text-xs font-semibold text-primary hover:underline focus:underline opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap mt-1">Edit</button>
                  </div>
                </div>
              </div>
            </div>
            
            <div v-if="submitError" class="error-strip" role="alert">
              <AlertCircle :size="18" aria-hidden="true" />
              <span>{{ submitError }}</span>
            </div>
          </div>
        </div>

      </div> <!-- /Main Content Area -->

      <!-- Footer Actions -->
      <div class="px-6 md:px-8 py-4 border-t bg-muted/5 flex items-center justify-between">
        <button 
          v-if="currentStep > 1" 
          type="button" 
          class="btn btn-outline" 
          @click="prevStep"
        >
          Previous
        </button>
        <div v-else></div> <!-- Spacer -->

        <div class="flex items-center gap-3">
          <RouterLink to="/tickets" class="btn btn-ghost text-muted-foreground">Cancel</RouterLink>
          <button 
            v-if="currentStep < 4" 
            type="button" 
            class="btn btn-primary min-w-[100px]" 
            @click="nextStep"
          >
            Next
          </button>
          <button 
            v-else
            type="submit" 
            class="btn btn-primary min-w-[120px]" 
            :class="{ 'animate-pulse motion-reduce:animate-none': submitSuccess }"
            :disabled="tickets.loading || selectedOfficeClosed"
          >
            <Loader2 v-if="tickets.loading" :size="16" class="animate-spin" aria-hidden="true" />
            <Send v-else :size="16" aria-hidden="true" class="mr-1.5" />
            {{ t('ticket.create.review.submit') }}
          </button>
        </div>
      </div>
    </form>
    </template>

    
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import {
    AlertCircle,
    AlertTriangle,
    Check,
    CheckCircle2,
    Clock,
    Info,
    Loader2,
    Search,
    Send,
    Building2,
    ChevronRight,
    Briefcase,
    FileText,
    Paperclip,
    File,
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import DragDropZone from '@/components/animations/DragDropZone.vue';
import FileThumbnail from '@/components/FileThumbnail.vue';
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

const isDocumentFile = (file) => {
    if (!file?.type && !file?.name) return false;
    return file.type === 'application/pdf'
        || file.name?.endsWith('.pdf')
        || file.type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        || file.name?.endsWith('.docx')
        || file.name?.endsWith('.doc');
};

// Surfaces the X-Spam-Warning header emitted by the SpamGuard
// middleware when the composite score is in the 20-39 warning tier.
const spamWarning = ref(null);

const serviceSearch = ref('');
const selectedService = ref(null);
const selectedOffice = ref(null);  // null = "All offices"

const currentStep = ref(1);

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

const DEFAULT_VISIBLE = 8;
const searchActive = computed(() => serviceSearch.value.trim().length >= 2);

const matchingOffices = computed(() => {
    if (!searchActive.value) return [];
    const q = serviceSearch.value.trim().toLowerCase();
    const seen = new Map();
    for (const s of services.items) {
        if (s.office && s.office.name) {
            const officeName = s.office.name.toLowerCase();
            const officeCode = (s.office.code || '').toLowerCase();
            if (officeName.includes(q) || officeCode.includes(q)) {
                if (!seen.has(s.office.name)) seen.set(s.office.name, s.office);
            }
        }
    }
    return Array.from(seen.values()).sort((a, b) =>
        (a.name || '').localeCompare(b.name || '')
    );
});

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

function nextStep() {
    errors.service = '';
    errors.title = '';
    errors.description = '';

    if (currentStep.value === 1) {
        if (!selectedService.value) {
            errors.service = t('ticket.create.fields.selectService');
            ui.toastError(errors.service);
            return;
        }
    } else if (currentStep.value === 2) {
        let hasErrors = false;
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
        if (hasErrors) return;
    }
    
    if (currentStep.value < 4) {
        currentStep.value++;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function prevStep() {
    if (currentStep.value > 1) {
        currentStep.value--;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function goToStep(step) {
    if (step < currentStep.value) {
        currentStep.value = step;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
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
        await services.fetchAvailableServices(params);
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
    submitError.value = '';
    spamWarning.value = null;

    let hasErrors = false;

    // Attachments are optional. We only validate the per-file size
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
