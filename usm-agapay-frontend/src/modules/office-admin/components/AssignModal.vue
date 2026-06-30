<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="close">
    <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
      <header class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
          <h2 class="text-lg font-semibold text-foreground">{{ mode === 'reassign' ? 'Reassign Ticket' : 'Assign Ticket' }}</h2>
          <p class="mt-1 text-sm text-muted-foreground">Choose an active staff member in this office.</p>
        </div>
        <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="close">
          <X size="18" />
        </button>
      </header>

      <main class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <div v-if="isLoadingStaff" class="flex justify-center py-10">
          <Loader2 size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="activeStaff.length === 0" class="rounded-md border border-dashed border-border py-8 text-center text-sm text-muted-foreground">
          No active service staff found for this office.
        </div>

        <div v-else class="space-y-2">
          <label
            v-for="staff in activeStaff"
            :key="staff.id"
            class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/40"
            :class="Number(selectedStaffId) === Number(staff.id) ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-border'"
          >
            <span class="flex min-w-0 items-center gap-3">
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">
                {{ initials(staff.name) }}
              </span>
              <span class="min-w-0">
                <span class="block truncate text-sm font-medium text-foreground">{{ staff.name }}</span>
                <span class="block truncate text-xs text-muted-foreground">{{ staff.email }}</span>
              </span>
            </span>

            <span class="flex shrink-0 items-center gap-3">
              <span class="rounded-full border px-2 py-0.5 text-xs font-medium tabular-nums" :class="countClass(activeTicketCount(staff))">
                {{ activeTicketCount(staff) }} active
              </span>
              <input v-model="selectedStaffId" type="radio" name="staff_id" :value="staff.id" class="h-4 w-4 accent-primary" />
            </span>
          </label>
        </div>

        <p v-if="errorMessage" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
          {{ errorMessage }}
        </p>
      </main>

      <footer class="flex items-center justify-end gap-2 border-t border-border bg-muted/30 px-5 py-4">
        <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="close">
          Cancel
        </button>
        <button
          type="button"
          class="inline-flex min-w-28 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
          :disabled="!selectedStaffId || isSubmitting || isLoadingStaff"
          @click="submit"
        >
          <Loader2 v-if="isSubmitting" size="16" class="animate-spin" />
          {{ isSubmitting ? 'Saving' : 'Confirm' }}
        </button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Loader2, X } from 'lucide-vue-next';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';

const props = defineProps({
  isOpen: { type: Boolean, default: false },
  ticketId: { type: [Number, String], default: null },
  mode: {
    type: String,
    default: 'assign',
    validator: (value) => ['assign', 'reassign'].includes(value),
  },
  staffTicketCounts: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['close', 'success']);
const auth = useAuthStore();

const staffList = ref([]);
const selectedStaffId = ref(null);
const isLoadingStaff = ref(false);
const isSubmitting = ref(false);
const errorMessage = ref('');

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);
const activeStaff = computed(() => staffList.value.filter((staff) => staff.status === 'active'));

watch(() => props.isOpen, (isOpen) => {
  if (!isOpen) return;
  selectedStaffId.value = null;
  errorMessage.value = '';
  fetchStaff();
});

async function fetchStaff() {
  if (!officeId.value) {
    errorMessage.value = 'No office is attached to your account.';
    staffList.value = [];
    return;
  }

  isLoadingStaff.value = true;

  try {
    const { data } = await api.get(`/offices/${officeId.value}/staff`);
    staffList.value = Array.isArray(data.data) ? data.data : [];
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to load office staff.';
  } finally {
    isLoadingStaff.value = false;
  }
}

async function submit() {
  if (!selectedStaffId.value || !props.ticketId) return;

  isSubmitting.value = true;
  errorMessage.value = '';

  try {
    const payload = { staff_id: selectedStaffId.value };
    if (props.mode === 'reassign') {
      await api.patch(`/office/tickets/${props.ticketId}/reassign`, payload);
    } else {
      await api.post(`/office/tickets/${props.ticketId}/assign`, payload);
    }

    emit('success');
  } catch (error) {
    errorMessage.value = error.response?.data?.message || error.response?.data?.errors?.staff_id?.[0] || `Failed to ${props.mode} ticket.`;
  } finally {
    isSubmitting.value = false;
  }
}

function close() {
  if (!isSubmitting.value) emit('close');
}

function activeTicketCount(staff) {
  return props.staffTicketCounts?.[staff.id] || 0;
}

function countClass(count) {
  if (count === 0) return 'border-emerald-200 bg-emerald-50 text-emerald-700';
  if (count >= 5) return 'border-amber-200 bg-amber-50 text-amber-700';
  return 'border-border bg-muted text-muted-foreground';
}

function initials(name = '') {
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase() || 'ST';
}
</script>
