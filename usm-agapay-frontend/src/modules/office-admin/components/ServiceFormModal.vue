<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="$emit('close')" role="dialog" aria-modal="true">
    <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
      <header class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
          <h2 class="text-lg font-semibold text-foreground">{{ isEditing ? 'Edit Service' : 'Create Service' }}</h2>
          <p class="mt-1 text-sm text-muted-foreground">{{ isEditing ? 'Update the service details below.' : 'Add a new service for your office.' }}</p>
        </div>
        <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="$emit('close')">
          <X :size="18" />
        </button>
      </header>

      <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="handleSubmit">
        <main class="space-y-4 px-5 py-4">
          <!-- Service Name -->
          <div>
            <label for="svc-name" class="mb-1 block text-sm font-medium text-foreground">Service Name <span class="text-red-500">*</span></label>
            <input
              id="svc-name"
              v-model="form.name"
              type="text"
              required
              maxlength="150"
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
              placeholder="e.g. Transcript Request"
            />
          </div>

          <!-- Description -->
          <div>
            <label for="svc-desc" class="mb-1 block text-sm font-medium text-foreground">Description</label>
            <textarea
              id="svc-desc"
              v-model="form.description"
              rows="3"
              maxlength="500"
              class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none resize-none focus-visible:ring-1 focus-visible:ring-ring"
              placeholder="Brief description of what this service does..."
            />
          </div>

          <!-- ARTA Classification -->
          <div>
            <label for="svc-arta" class="mb-1 block text-sm font-medium text-foreground">ARTA Classification <span class="text-red-500">*</span></label>
            <select
              id="svc-arta"
              v-model="form.arta_classification"
              required
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            >
              <option value="simple">Simple (3 working days)</option>
              <option value="complex">Complex (7 working days)</option>
              <option value="highly_technical">Highly Technical (20 working days)</option>
            </select>
          </div>

          <!-- Priority Level -->
          <div>
            <label for="svc-priority" class="mb-1 block text-sm font-medium text-foreground">Priority Level</label>
            <select
              id="svc-priority"
              v-model="form.priority_level"
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
            >
              <option value="low">{{ t('priority.low') }}</option>
              <option value="medium">{{ t('priority.medium') }}</option>
              <option value="high">{{ t('priority.high') }}</option>
              <option value="critical">{{ t('priority.critical') }}</option>
            </select>
          </div>



          <!-- Active Toggle -->
          <div class="flex items-center gap-3 rounded-lg border border-border bg-muted/20 px-4 py-3">
            <label for="svc-active" class="flex-1 text-sm font-medium text-foreground">Active</label>
            <button
              id="svc-active"
              type="button"
              role="switch"
              :aria-checked="form.active"
              class="relative h-6 w-11 rounded-full transition-colors"
              :class="form.active ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-700'"
              @click="form.active = !form.active"
            >
              <span
                class="block h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                :class="form.active ? 'translate-x-[22px]' : 'translate-x-[2px]'"
              />
            </button>
          </div>

          <!-- Error -->
          <p v-if="error" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
            {{ error }}
          </p>
        </main>

        <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
          <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="$emit('close')">
            Cancel
          </button>
          <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
            :disabled="isSaving"
          >
            <Loader2 v-if="isSaving" :size="16" class="animate-spin" />
            {{ isEditing ? 'Update Service' : 'Create Service' }}
          </button>
        </footer>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Loader2, X } from 'lucide-vue-next';
import api from '@/services/api';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const props = defineProps({
  service: { type: Object, default: null },
  officeId: { type: [Number, String], required: true },
});

const emit = defineEmits(['close', 'saved']);

const isEditing = computed(() => !!props.service);

const form = reactive({
  name: '',
  description: '',
  arta_classification: 'simple',
  priority_level: 'medium',
  active: true,
});


const isSaving = ref(false);
const error = ref('');

onMounted(() => {
  if (props.service) {
    form.name = props.service.name || '';
    form.description = props.service.description || '';
    form.arta_classification = props.service.arta_classification || 'simple';
    form.priority_level = props.service.priority_level || 'medium';
    form.active = props.service.active ?? true;
  }
});



async function handleSubmit() {
  isSaving.value = true;
  error.value = '';

  const payload = {
    name: form.name,
    description: form.description,
    arta_classification: form.arta_classification,
    priority_level: form.priority_level,
    active: form.active,
    office_id: props.officeId,
  };

  try {
    if (isEditing.value) {
      await api.patch(`/services/${props.service.id}`, payload);
    } else {
      await api.post('/services', payload);
    }
    emit('saved');
  } catch (err) {
    const messages = err.response?.data?.errors;
    if (messages) {
      error.value = Object.values(messages).flat().join(', ');
    } else {
      error.value = err.response?.data?.message || 'Failed to save service.';
    }
  } finally {
    isSaving.value = false;
  }
}
</script>
