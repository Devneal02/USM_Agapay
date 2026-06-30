<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="close">
    <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
      <header class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
          <h2 class="text-lg font-semibold text-foreground">Transfer Ticket</h2>
          <p class="mt-1 text-sm text-muted-foreground">Route this ticket to another active service.</p>
        </div>
        <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="close">
          <X size="18" />
        </button>
      </header>

      <main class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <div v-if="isLoadingServices" class="flex justify-center py-10">
          <Loader2 size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else class="space-y-5">
          <section class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="service-search">Destination Service</label>
            <div class="relative">
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
              <input
                id="service-search"
                v-model="searchQuery"
                type="search"
                placeholder="Search service or office"
                class="h-10 w-full rounded-md border border-input bg-background px-3 pl-9 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
              />
            </div>

            <div class="max-h-64 overflow-y-auto rounded-md border border-border">
              <template v-for="group in filteredGroupedServices" :key="group.office.id">
                <div class="sticky top-0 border-b border-border bg-muted px-3 py-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                  {{ group.office.name }}
                </div>
                <label
                  v-for="service in group.services"
                  :key="service.id"
                  class="flex cursor-pointer items-start gap-3 border-b border-border px-3 py-2.5 last:border-b-0 hover:bg-muted/40"
                  :class="String(selectedServiceId) === String(service.id) ? 'bg-primary/5' : ''"
                >
                  <input v-model="selectedServiceId" type="radio" name="destination_service_id" :value="service.id" class="mt-1 h-4 w-4 accent-primary" />
                  <span class="min-w-0">
                    <span class="block text-sm font-medium text-foreground">{{ service.name }}</span>
                    <span class="block text-xs text-muted-foreground">{{ service.description || service.arta_classification }}</span>
                  </span>
                </label>
              </template>

              <div v-if="filteredGroupedServices.length === 0" class="px-3 py-8 text-center text-sm text-muted-foreground">
                No matching active services.
              </div>
            </div>
          </section>

          <section v-if="selectedOffice" class="flex gap-3 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sky-900">
            <Building2 size="18" class="mt-0.5 shrink-0 text-sky-700" />
            <div>
              <p class="text-sm font-semibold">Destination office: {{ selectedOffice.name }}</p>
              <p class="mt-1 text-xs text-sky-800">The destination office is derived from the selected service.</p>
            </div>
          </section>

          <section class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="transfer-reason">Transfer Reason</label>
            <textarea
              id="transfer-reason"
              v-model="transferReason"
              rows="4"
              required
              placeholder="Explain why this ticket should be transferred."
              class="w-full resize-none rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            />
            <p class="text-xs text-muted-foreground">Required. Minimum 10 characters.</p>
          </section>

          <p v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ errorMessage }}
          </p>
        </div>
      </main>

      <footer class="flex items-center justify-end gap-2 border-t border-border bg-muted/30 px-5 py-4">
        <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="close">
          Cancel
        </button>
        <button
          type="button"
          class="inline-flex min-w-36 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
          :disabled="!isValid || isSubmitting || isLoadingServices"
          @click="submit"
        >
          <Loader2 v-if="isSubmitting" size="16" class="animate-spin" />
          {{ isSubmitting ? 'Transferring' : 'Transfer Ticket' }}
        </button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Building2, Loader2, Search, X } from 'lucide-vue-next';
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
const searchQuery = ref('');
const isLoadingServices = ref(false);
const isSubmitting = ref(false);
const errorMessage = ref('');

watch(() => props.isOpen, (isOpen) => {
  if (!isOpen) return;
  selectedServiceId.value = null;
  transferReason.value = '';
  searchQuery.value = '';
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

const filteredGroupedServices = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();
  if (!query) return groupedServices.value;

  return groupedServices.value
    .map((group) => ({
      ...group,
      services: group.services.filter((service) => (
        service.name.toLowerCase().includes(query)
        || (service.description || '').toLowerCase().includes(query)
        || group.office.name.toLowerCase().includes(query)
      )),
    }))
    .filter((group) => group.services.length > 0);
});

const selectedService = computed(() => services.value.find((service) => String(service.id) === String(selectedServiceId.value)) || null);
const selectedOffice = computed(() => selectedService.value?.office || null);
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
