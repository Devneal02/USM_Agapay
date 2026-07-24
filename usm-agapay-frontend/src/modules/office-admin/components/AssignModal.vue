<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="close">
    <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
      <header class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
          <h2 class="text-lg font-semibold text-foreground">
          <h2 class="text-lg font-semibold text-foreground">
            {{ isConfirming ? 'Confirm Assignment' : (mode === 'reassign' ? 'Reassign Ticket' : 'Assign Ticket') }}
          </h2>
          <p class="mt-1 text-sm text-muted-foreground">
            {{ isConfirming ? 'Please confirm you want to proceed.' : (mode === 'reassign' ? 'Select a different staff member to handle this ticket.' : 'Select a staff member to handle this ticket.') }}
          </p>
        </div>
        <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="close">
          <X :size="18" />
        </button>
      </header>

      <main class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <div v-if="isLoading" class="flex justify-center py-10">
          <Loader2 :size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="isConfirming" class="flex flex-col items-center justify-center py-10 space-y-4">
          <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary mb-2">
            <Check :size="24" />
          </div>
          <p class="text-center text-foreground font-medium text-lg">
            Are you sure you want to assign this ticket to <span class="font-bold">{{ selectedStaffName }}</span>?
          </p>
          <p v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400 w-full mt-4">
            {{ errorMessage }}
          </p>
        </div>

        <div v-else class="space-y-4">
          <div class="relative">
            <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
            <input
              v-model.trim="searchQuery"
              type="search"
              placeholder="Search staff by name or email..."
              class="h-10 w-full rounded-md border border-input bg-background pl-9 pr-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            />
          </div>

          <div class="max-h-64 overflow-y-auto rounded-md border border-border">
            <template v-if="filteredStaff.length > 0">
              <button
                v-for="member in filteredStaff"
                :key="member.id"
                type="button"
                class="flex w-full items-center gap-3 border-b border-border px-3 py-2.5 text-left last:border-b-0 transition-colors"
                :class="[
                  String(selectedStaffId) === String(member.id) ? 'bg-primary/5' : '',
                  member.has_active_ticket ? 'cursor-not-allowed opacity-50' : 'hover:bg-muted/40',
                ]"
                :disabled="member.has_active_ticket"
                @click="!member.has_active_ticket && (selectedStaffId = member.id)"
              >
                <div class="h-8 w-8 shrink-0 rounded-full bg-muted flex items-center justify-center text-xs font-medium text-muted-foreground">
                  {{ (member.name || 'U').charAt(0).toUpperCase() }}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-foreground truncate">{{ member.name }}</p>
                  <p class="text-xs text-muted-foreground truncate">{{ member.email }}</p>
                </div>
                <span v-if="member.has_active_ticket" class="shrink-0 text-xs text-amber-600 dark:text-amber-400 font-medium">
                  Busy
                </span>
                <Check v-else-if="String(selectedStaffId) === String(member.id)" :size="16" class="shrink-0 text-primary" />
              </button>
            </template>

            <div v-else class="px-3 py-8 text-center text-sm text-muted-foreground">
              {{ searchQuery ? 'No staff members match your search.' : 'No staff members available in this office.' }}
            </div>
          </div>

          <p v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
            {{ errorMessage }}
          </p>
        </div>
      </main>

      <footer class="flex items-center justify-end gap-2 border-t border-border bg-muted/30 px-5 py-4">
        <button v-if="isConfirming && !isSubmitting" type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="isConfirming = false">
          Go Back
        </button>
        <button v-else type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="close">
          Cancel
        </button>

        <button
          v-if="isConfirming"
          type="button"
          class="inline-flex min-w-36 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
          :disabled="isSubmitting"
          @click="submit"
        >
          <Loader2 v-if="isSubmitting" :size="16" class="animate-spin" />
          {{ isSubmitting ? 'Saving...' : 'Yes, Assign' }}
        </button>
        <button
          v-else
          type="button"
          class="inline-flex min-w-36 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
          :disabled="!selectedStaffId"
          @click="isConfirming = true"
        >
          {{ mode === 'reassign' ? 'Reassign Ticket' : 'Assign Ticket' }}
        </button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Check, Loader2, Search, X } from 'lucide-vue-next';
import api from '@/services/api';

const props = defineProps({
  isOpen: { type: Boolean, default: false },
  ticketId: { type: [Number, String], default: null },
  officeId: { type: [Number, String], default: null },
  mode: { type: String, default: 'assign' },
});

const emit = defineEmits(['close', 'success']);

const staff = ref([]);
const selectedStaffId = ref(null);
const searchQuery = ref('');
const isLoading = ref(false);
const isSubmitting = ref(false);
const isConfirming = ref(false);
const errorMessage = ref('');

watch(() => props.isOpen, (isOpen) => {
  if (!isOpen) return;
  selectedStaffId.value = null;
  searchQuery.value = '';
  errorMessage.value = '';
  isConfirming.value = false;
  fetchStaff();
});

const filteredStaff = computed(() => {
  const query = searchQuery.value.toLowerCase();
  if (!query) return staff.value;
  return staff.value.filter(
    (m) => (m.name || '').toLowerCase().includes(query) || (m.email || '').toLowerCase().includes(query),
  );
});

const selectedStaffName = computed(() => {
  const member = staff.value.find((m) => m.id === selectedStaffId.value);
  return member ? member.name : '';
});

async function fetchStaff() {
  if (!props.officeId) {
    errorMessage.value = 'No office associated with this ticket.';
    return;
  }
  isLoading.value = true;
  try {
    const { data } = await api.get(`/offices/${props.officeId}/staff`, {
      params: { context: 'assign' },
    });
    staff.value = data.data ?? [];
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to load staff.';
  } finally {
    isLoading.value = false;
  }
}

async function submit() {
  if (!selectedStaffId.value || !props.ticketId) return;

  isSubmitting.value = true;
  errorMessage.value = '';

  try {
    if (props.mode === 'reassign') {
      await api.patch(`/office/tickets/${props.ticketId}/reassign`, {
        staff_id: selectedStaffId.value,
      });
    } else {
      await api.post(`/office/tickets/${props.ticketId}/assign`, {
        staff_id: selectedStaffId.value,
      });
    }
    emit('success');
  } catch (error) {
    errorMessage.value =
      error.response?.data?.errors?.staff_id?.[0]
      || error.response?.data?.message
      || 'Failed to assign ticket.';
  } finally {
    isSubmitting.value = false;
  }
}

function close() {
  if (!isSubmitting.value) emit('close');
}
</script>
