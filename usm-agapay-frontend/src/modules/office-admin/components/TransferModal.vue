<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="close" role="dialog" aria-modal="true">
    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
      <header class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
          <h2 class="text-lg font-semibold text-foreground">Transfer ticket</h2>
          <p class="mt-1 text-sm text-muted-foreground">Move this ticket to a different office. The client and the new office will be notified.</p>
        </div>
        <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="close">
          <X size="18" />
        </button>
      </header>

      <main class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <div v-if="isLoadingServices" class="flex justify-center py-10">
          <Loader2 size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else class="space-y-4">
          <section>
            <label class="mb-1 block text-sm font-medium text-foreground" for="service-select">Destination service <span class="text-red-500">*</span></label>
            <select
              id="service-select"
              v-model="selectedServiceId"
              required
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            >
              <option :value="null" disabled>Select destination service...</option>
              <optgroup v-for="group in groupedServices" :key="group.office.id" :label="group.office.name">
                <option v-for="service in group.services" :key="service.id" :value="service.id">
                  {{ service.name }}
                </option>
              </optgroup>
            </select>
          </section>

          <section>
            <label class="mb-1 block text-sm font-medium text-foreground" for="transfer-reason">Reason for transfer <span class="text-red-500">*</span></label>
            <textarea
              id="transfer-reason"
              v-model="transferReason"
              rows="4"
              required
              minlength="10"
              placeholder="Why is this ticket being transferred?"
              class="w-full resize-none rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            />
            <p class="mt-1 text-xs text-muted-foreground">Min 10 characters. Visible to the client.</p>
          </section>

          <p v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ errorMessage }}
          </p>
        </div>
      </main>

      <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
        <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-muted" @click="close">
          Cancel
        </button>
        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
          :disabled="!isValid || isSubmitting || isLoadingServices"
          @click="submit"
        >
          <Loader2 v-if="isSubmitting" size="16" class="animate-spin" />
          {{ isSubmitting ? 'Transferring' : 'Review Transfer' }}
          <ArrowRightLeft v-if="!isSubmitting" size="16" />
        </button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { ArrowRightLeft, Loader2, X } from 'lucide-vue-next';
import api from '@/services/api';

const props = defineProps({
  isOpen: { type: Boolean, default: false },
  ticketId: { type: [Number, String], default: null },
  currentServiceId: { type: [Number, String], default: null },
});

const emit = defineEmits(['close', 'success']);

const services = ref([]);
const selectedServiceId = ref(null);
const transferReason = ref('');
const isLoadingServices = ref(false);
const isSubmitting = ref(false);
const errorMessage = ref('');

watch(() => props.isOpen, (isOpen) => {
  if (!isOpen) return;
  selectedServiceId.value = null;
  transferReason.value = '';
  errorMessage.value = '';
  fetchServices();
});

async function fetchServices() {
  isLoadingServices.value = true;

  try {
    const { data } = await api.get('/services', {
      params: {
        active: true,
        per_page: 100,
      },
    });

    services.value = (Array.isArray(data.data) ? data.data : []).filter((service) => (
      service.active !== false && String(service.id) !== String(props.currentServiceId)
    ));
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to load services.';
  } finally {
    isLoadingServices.value = false;
  }
}

const groupedServices = computed(() => {
  const groups = new Map();

  services.value.forEach((service) => {
    const office = service.office || { id: service.office_id || 'unknown', name: 'Unknown Office' };
    const key = office.id || 'unknown';

    if (!groups.has(key)) {
      groups.set(key, {
        office,
        services: [],
      });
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

const isValid = computed(() => selectedServiceId.value && transferReason.value.trim().length >= 10);

async function submit() {
  if (!isValid.value || !props.ticketId) return;

  isSubmitting.value = true;
  errorMessage.value = '';

  try {
    await api.post(`/office/tickets/${props.ticketId}/transfer`, {
      destination_service_id: selectedServiceId.value,
      transfer_reason: transferReason.value.trim(),
    });

    emit('success');
  } catch (error) {
    errorMessage.value = error.response?.data?.errors?.destination_service_id?.[0]
      || error.response?.data?.errors?.transfer_reason?.[0]
      || error.response?.data?.message
      || 'Failed to transfer ticket.';
  } finally {
    isSubmitting.value = false;
  }
}

function close() {
  if (!isSubmitting.value) emit('close');
}
</script>
