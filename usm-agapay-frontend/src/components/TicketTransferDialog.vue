<template>
  <Teleport to="body">
    <Transition :name="reducedMotion ? 'tt-fade' : 'tt-pop'">
      <div
        v-if="open"
        class="fixed inset-0 z-[55] flex items-center justify-center px-4"
        role="dialog" aria-modal="true"
        @mousedown.self="close"
      >
        <div
          class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
          aria-hidden="true"
          @click="close"
        />
        <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="tt-title"
          class="relative w-full max-w-lg rounded-xl bg-card border border-border shadow-2xl flex flex-col max-h-[90vh]"
        >
          <header class="px-6 pt-6 pb-3 border-b border-border shrink-0">
            <h2 id="tt-title" class="text-lg font-semibold text-foreground">{{ t('transfer.title') }}</h2>
            <p class="mt-1 text-xs text-muted-foreground text-pretty">
              {{ t('transfer.description') }}
            </p>
          </header>

          <div v-if="step === 1" class="px-6 py-4 space-y-4 overflow-y-auto custom-scrollbar flex-1">
            <div v-if="loadError" class="error-strip" role="alert">
              <AlertCircle :size="16" />
              <span>{{ loadError }}</span>
            </div>

            <!-- Service Selection -->
            <div class="form-field">
              <label for="tt-service-select" class="form-label">{{ t('transfer.destinationLabel') }} <span class="text-red-500">*</span></label>
              
              <div v-if="loadingServices" class="flex justify-center py-4">
                <Loader2 :size="20" class="animate-spin text-muted-foreground" />
              </div>
              <SearchableSelect
                v-else
                v-model="selectedServiceId"
                :options="serviceOptions"
                option-value="value"
                option-label="label"
                option-group="group"
                :placeholder="t('transfer.destinationPlaceholder', 'Select destination service...')"
                searchable
                :search-threshold="8"
                :search-placeholder="t('transfer.searchServices', 'Search services...')"
                :empty-message="t('transfer.noServices', 'No matching services.')"
                :disabled="submitting"
                :aria-label="t('transfer.destinationLabel')"
              />
            </div>

            <!-- Transfer Reason -->
            <div class="form-field">
              <label for="tt-reason" class="form-label">{{ t('transfer.reasonLabel') }} <span class="text-red-500">*</span></label>
              <textarea
                id="tt-reason"
                v-model="reason"
                class="textarea min-h-[100px]"
                :placeholder="t('transfer.reasonPlaceholder')"
                :disabled="submitting"
              />
              <p class="mt-1 text-xs text-muted-foreground">{{ t('transfer.reasonHint') }}</p>
            </div>
          </div>
          
          <div v-else-if="step === 2" class="px-6 py-4 space-y-4 overflow-y-auto custom-scrollbar flex-1">
            <div v-if="loadError" class="error-strip" role="alert">
              <AlertCircle :size="16" />
              <span>{{ loadError }}</span>
            </div>
            
            <div class="rounded-lg border border-border overflow-hidden">
              <div class="bg-muted px-4 py-2 border-b border-border">
                <h3 class="text-sm font-semibold text-foreground">Transfer Confirmation</h3>
              </div>
              <div class="p-4 space-y-4 bg-card">
                <div>
                  <p class="text-xs text-muted-foreground font-medium uppercase tracking-wider mb-1">Destination Office</p>
                  <div class="flex items-center gap-2 text-sm text-foreground">
                    <Building2 :size="16" class="text-primary shrink-0" />
                    <span class="font-semibold">{{ selectedOffice?.name }}</span>
                  </div>
                </div>
                
                <div>
                  <p class="text-xs text-muted-foreground font-medium uppercase tracking-wider mb-1">Selected Service</p>
                  <div class="text-sm text-foreground">
                    <div class="font-medium">{{ selectedService?.name }}</div>
                    <div class="text-xs text-muted-foreground mt-0.5" v-if="selectedService?.description || selectedService?.arta_classification">
                      {{ selectedService?.description || selectedService?.arta_classification }}
                    </div>
                  </div>
                </div>
                
                <div>
                  <p class="text-xs text-muted-foreground font-medium uppercase tracking-wider mb-1">Reason for Transfer</p>
                  <div class="text-sm text-foreground bg-muted/30 p-3 rounded border border-border whitespace-pre-wrap">{{ reason }}</div>
                </div>
              </div>
            </div>
            
            <div class="rounded-lg border border-sky-200 bg-sky-50 p-3 text-sky-900 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-300 flex gap-3 mt-4">
              <AlertCircle :size="18" class="mt-0.5 shrink-0 text-sky-700 dark:text-sky-400" />
              <p class="text-sm leading-relaxed">
                You are about to transfer this ticket to the office above. The ticket will be reassigned, and the new office will be notified. This action cannot be undone.
              </p>
            </div>
          </div>

          <footer class="px-6 pb-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 border-t border-border pt-4 shrink-0">
            <template v-if="step === 1">
              <button
                type="button"
                class="btn btn-ghost rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                @click="close"
              >
                {{ t('common.cancel') }}
              </button>
              <button
                type="button"
                class="btn btn-primary rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :disabled="!canSubmit"
                @click="submit"
              >
                Review Transfer <ArrowRightLeft :size="14" class="ml-1" />
              </button>
            </template>
            
            <template v-else-if="step === 2">
              <button
                type="button"
                class="btn btn-ghost rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :disabled="submitting"
                @click="step = 1"
              >
                Back
              </button>
              <button
                type="button"
                class="btn btn-primary rounded-full transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :disabled="submitting"
                @click="submit"
              >
                <Loader2 v-if="submitting" :size="14" class="animate-spin motion-reduce:animate-none mr-2" />
                <ArrowRightLeft v-else :size="14" class="mr-2" />
                Confirm Transfer
              </button>
            </template>
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { AlertCircle, ArrowRightLeft, Building2, Loader2 } from 'lucide-vue-next';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import SearchableSelect from '@/components/SearchableSelect.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  ticketId: { type: [String, Number], required: true },
  currentServiceId: { type: [String, Number], default: null },
  currentOfficeId: { type: [String, Number], default: null },
});
const emit = defineEmits(['update:open', 'transferred', 'error']);

const { t } = useI18n();
const step = ref(1);
const selectedServiceId = ref('');
const reason = ref('');
const submitting = ref(false);
const loadingServices = ref(false);
const loadError = ref(null);
const services = ref([]);

const reducedMotion = ref(false);
if (typeof window !== 'undefined') {
  const mql = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion.value = mql.matches;
  const onChange = (e) => { reducedMotion.value = e.matches; };
  mql.addEventListener?.('change', onChange);
  onBeforeUnmount(() => mql.removeEventListener?.('change', onChange));
}

// Group services by office
const groupedServices = computed(() => {
  const groups = new Map();

  services.value.forEach((service) => {
    const office = service.office || { id: service.office_id || 'unknown', name: 'Unknown Office' };
    const key = office.id || 'unknown';

    if (!groups.has(key)) {
      groups.set(key, { office, services: [] });
    }
    groups.get(key).services.push(service);
  });

  return Array.from(groups.values())
    .map((group) => ({
      ...group,
      services: group.services.sort((a, b) => a.name.localeCompare(b.name)),
    }))
    .sort((a, b) => a.office.name.localeCompare(b.office.name));
});

// Options fed to the reusable SearchableSelect, grouped by office.
const serviceOptions = computed(() =>
    groupedServices.value.flatMap((group) =>
        group.services.map((service) => ({
            value: service.id,
            label: service.name,
            group: group.office.name,
        })),
    ),
);

const selectedService = computed(() =>
  services.value.find((s) => String(s.id) === String(selectedServiceId.value)) || null
);
const selectedOffice = computed(() => selectedService.value?.office || null);

const canSubmit = computed(() => {
  if (!selectedServiceId.value) return false;
  if (reason.value.trim().length < 10) return false;
  return true;
});

// Load services when dialog opens
watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      step.value = 1;
      selectedServiceId.value = '';
      reason.value = '';
      loadError.value = null;
      document.body.style.overflow = 'hidden';
      await fetchServices();
    } else {
      document.body.style.overflow = '';
    }
  },
);

onBeforeUnmount(() => {
  document.body.style.overflow = '';
});

async function fetchServices() {
  loadingServices.value = true;
  try {
    const { data } = await api.get('/services', {
      params: { active: 1, per_page: 100 },
    });

    services.value = (Array.isArray(data.data) ? data.data : []).filter(
      (service) => 
        service.active !== false && 
        String(service.id) !== String(props.currentServiceId) &&
        (!props.currentOfficeId || String(service.office_id) !== String(props.currentOfficeId))
    );
  } catch (err) {
    loadError.value = apiErrorMessage(err, 'Failed to load services.');
  } finally {
    loadingServices.value = false;
  }
}

function close() {
  if (submitting.value) return;
  emit('update:open', false);
}

async function submit() {
  if (!canSubmit.value) return;
  if (step.value === 1) {
    step.value = 2;
    return;
  }
  submitting.value = true;
  loadError.value = null;
  try {
    const { data } = await api.post(`/office/tickets/${props.ticketId}/transfer`, {
      destination_service_id: selectedServiceId.value,
      transfer_reason: reason.value.trim(),
    });
    emit('transferred', data);
    emit('update:open', false);
  } catch (err) {
    loadError.value = apiErrorMessage(err, 'Failed to transfer ticket.');
    emit('error', err);
  } finally {
    submitting.value = false;
  }
}
</script>

<style scoped>
.tt-fade-enter-active,
.tt-fade-leave-active {
  transition: opacity 120ms ease-out;
}
.tt-fade-enter-from,
.tt-fade-leave-to {
  opacity: 0;
}

.tt-pop-enter-active {
  transition: opacity 180ms ease-out;
}
.tt-pop-leave-active {
  transition: opacity 120ms ease-in;
}
.tt-pop-enter-from,
.tt-pop-leave-to {
  opacity: 0;
}
.tt-pop-enter-active > :last-child,
.tt-pop-leave-active > :last-child {
  transition: transform 180ms cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.tt-pop-leave-active > :last-child {
  transition-timing-function: ease-in;
}
.tt-pop-enter-from > :last-child,
.tt-pop-leave-to > :last-child {
  transform: translateY(8px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .tt-pop-enter-active,
  .tt-pop-leave-active,
  .tt-pop-enter-active > :last-child,
  .tt-pop-leave-active > :last-child {
    transition: none !important;
  }
}
</style>
