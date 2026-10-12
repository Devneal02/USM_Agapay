<template>
  <Teleport to="body">
    <dialog ref="dialog" class="details-dialog m-auto w-[calc(100%_-_2rem)] max-w-2xl rounded-xl border border-border bg-background p-0 text-foreground shadow-xl" aria-labelledby="entity-details-title" @cancel.prevent="close" @click="backdropClose">
      <div class="flex max-h-[85dvh] flex-col">
        <header class="flex items-center justify-between gap-4 border-b border-border px-5 py-4">
          <h2 id="entity-details-title" class="text-lg font-semibold">{{ kind === 'user' ? 'User details' : 'Office details' }}</h2>
          <button type="button" class="btn btn-ghost shrink-0" aria-label="Close details" @click="close"><X :size="18" /></button>
        </header>
        <div class="min-h-32 overflow-y-auto p-5 sm:p-6" :aria-busy="loading">
          <p v-if="loading" role="status" class="py-6 text-center text-muted-foreground">Loading details…</p>
          <div v-else-if="error" role="alert" class="space-y-3">
            <p>{{ error }}</p><button class="btn btn-secondary" @click="load">Try again</button>
          </div>
          <div v-else-if="data" class="space-y-6">
            <div class="flex items-center gap-4">
              <template v-if="kind === 'user'">
                <img v-if="data.avatar_url && !avatarFailed" :src="data.avatar_url" alt="" class="h-14 w-14 shrink-0 rounded-full object-cover" referrerpolicy="no-referrer" @error="avatarFailed = true" />
                <span v-else class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-muted font-semibold">{{ initials }}</span>
              </template>
              <div class="min-w-0"><h3 class="break-words text-xl font-semibold">{{ data.name }}</h3><p class="break-all text-sm text-muted-foreground">{{ kind === 'user' ? data.email : data.code }}</p></div>
              <StatusBadge class="ml-auto shrink-0" :status="kind === 'user' ? data.status : data.active" />
            </div>
            <dl v-if="kind === 'user'" class="grid gap-5 sm:grid-cols-2">
              <div><dt class="text-sm text-muted-foreground">Role</dt><dd class="mt-1 break-words font-medium">{{ data.role_label }}</dd></div>
              <div><dt class="text-sm text-muted-foreground">Assigned office</dt><dd class="mt-1 break-words font-medium">{{ data.office ? `${data.office.name} (${data.office.code})` : 'No office assigned' }}</dd></div>
              <div><dt class="text-sm text-muted-foreground">Email verification</dt><dd class="mt-1 font-medium">{{ data.email_verified ? 'Verified' : 'Not verified' }}</dd></div>
              <div><dt class="text-sm text-muted-foreground">Date joined</dt><dd class="mt-1 font-medium">{{ formatDate(data.created_at) }}</dd></div>
            </dl>
            <template v-else>
              <p class="whitespace-pre-line break-words text-sm text-muted-foreground">{{ data.description || 'No description provided.' }}</p>
              <section>
                <h3 class="font-semibold">Tickets · All time</h3>
                <p class="mt-1 text-xs text-muted-foreground">Tickets whose current office is this office. Completed includes resolved and closed tickets.</p>
                <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4"><div v-for="(label, key) in ticketLabels" :key="key" class="rounded-lg border border-border bg-muted/30 p-3"><dt class="text-xs text-muted-foreground">{{ label }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ Number(data.tickets[key]).toLocaleString() }}</dd></div></dl>
              </section>
              <dl class="grid grid-cols-2 gap-4"><div><dt class="text-sm text-muted-foreground">Staff members</dt><dd class="font-semibold">{{ data.staff_count }}</dd></div><div><dt class="text-sm text-muted-foreground">Services</dt><dd class="font-semibold">{{ data.services_count }}</dd></div></dl>
              <section>
                <h3 class="font-semibold">Weekly schedule</h3>
                <p v-if="!data.can_view_schedule" class="mt-2 text-sm text-muted-foreground">Schedule access is not included in your permissions.</p>
                <template v-else>
                  <p class="mt-1 text-xs text-muted-foreground">Philippine time (Asia/Manila)</p>
                  <dl class="mt-3 divide-y divide-border"><div v-for="day in schedule" :key="day.name" class="flex flex-wrap justify-between gap-2 py-2 text-sm"><dt>{{ day.name }}</dt><dd class="text-muted-foreground">{{ day.hours }}</dd></div></dl>
                </template>
              </section>
            </template>
          </div>
        </div>
      </div>
    </dialog>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';
import api from '@/services/api';
import StatusBadge from '@/components/StatusBadge.vue';
import { apiErrorMessage, formatDate } from '@/utils/format';

const props = defineProps({ kind: { type: String, required: true }, target: { type: Object, default: null } });
const emit = defineEmits(['close']);
const dialog = ref(null), data = ref(null), loading = ref(false), error = ref(''), avatarFailed = ref(false);
const ticketLabels = { total: 'Total', active: 'Active', completed: 'Completed', cancelled: 'Cancelled' };
const initials = computed(() => (data.value?.name || '').split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase());
const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const schedule = computed(() => [1, 2, 3, 4, 5, 6, 0].map(day => {
  const item = data.value?.schedules?.find(row => Number(row.day_of_week) === day);
  return { name: dayNames[day], hours: !item ? 'Not configured' : item.is_closed ? 'Closed' : item.open_time && item.close_time ? `${time(item.open_time)} – ${time(item.close_time)}` : 'Not configured' };
}));
function time(value) {
  const [hour, minute] = value.split(':');
  return `${Number(hour) % 12 || 12}:${minute} ${Number(hour) >= 12 ? 'PM' : 'AM'}`;
}
let request, generation = 0, returnFocus, previousOverflow;
async function load() {
  if (!props.target) return;
  request?.abort();
  request = new AbortController();
  const current = ++generation;
  loading.value = true; error.value = ''; data.value = null; avatarFailed.value = false;
  try {
    const response = await api.get(`/${props.kind === 'user' ? 'users' : 'offices'}/${props.target.id}/details`, { signal: request.signal });
    if (current === generation) data.value = response.data.data;
  } catch (e) {
    if (current === generation && e.code !== 'ERR_CANCELED') error.value = apiErrorMessage(e, 'Unable to load details. Please try again.');
  } finally { if (current === generation) loading.value = false; }
}
function cleanup() {
  ++generation; request?.abort(); dialog.value?.close();
  if (previousOverflow !== undefined) { document.body.style.overflow = previousOverflow; previousOverflow = undefined; }
  if (returnFocus?.isConnected) returnFocus.focus();
}
function close() { cleanup(); emit('close'); }
function backdropClose(event) {
  if (event.target !== dialog.value) return;
  const rect = dialog.value.getBoundingClientRect();
  if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close();
}
watch(() => props.target, async target => {
  if (!target) { cleanup(); return; }
  returnFocus = target.trigger?.querySelector('button') || document.activeElement;
  await nextTick();
  if (props.target !== target) return;
  if (previousOverflow === undefined) previousOverflow = document.body.style.overflow;
  document.body.style.overflow = 'hidden';
  dialog.value.showModal();
  load();
});
onBeforeUnmount(cleanup);
</script>

<style scoped>
.details-dialog::backdrop { background: rgb(0 0 0 / 45%); }
</style>
