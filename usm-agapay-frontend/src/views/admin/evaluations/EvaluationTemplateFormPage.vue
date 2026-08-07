<template>
  <div class="app-page">
    <AppPageHeader
      :title="t('evaluationBuilder.title')"
      :subtitle="t('evaluationBuilder.subtitle')"
    />

    <div class="w-full mx-auto space-y-4">
      <!-- Top Error Strip -->
      <div v-if="errorMessage" class="error-strip mb-4" role="alert">
        <AlertCircle :size="18" aria-hidden="true" />
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Template Settings -->
      <div class="bg-card border border-border rounded-lg p-4 mb-4 space-y-4">
          <SectionLabel tag="h3" mb="2">Template Settings</SectionLabel>
          <div class="space-y-3">
            <div>
              <label class="block text-xs font-medium text-foreground mb-1">Name <span class="text-red-500">*</span></label>
              <input
                v-model="formData.name"
                placeholder="e.g. Standard Service Evaluation"
                class="input"
              />
            </div>
            <div>
              <label class="block text-xs font-medium text-foreground mb-1">Description</label>
              <textarea
                v-model="formData.description"
                placeholder="Optional description"
                rows="2"
                class="textarea"
              ></textarea>
            </div>
            <div class="flex items-center gap-2 mt-4 py-2 border-t border-border/50 cursor-pointer w-max" @click="formData.active = !formData.active">
              <button
                type="button"
                role="switch"
                :aria-checked="formData.active"
                class="relative h-5 w-9 rounded-full transition-colors shrink-0 pointer-events-none"
                :class="formData.active ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-700'"
              >
                <span
                  class="block h-4 w-4 rounded-full bg-white shadow-sm transition-transform"
                  :class="formData.active ? 'translate-x-[18px]' : 'translate-x-[2px]'"
                />
              </button>
              <span class="text-xs font-medium text-foreground">Active (available for use)</span>
            </div>
          </div>
        </div>

        <div v-if="loading" class="py-12 flex justify-center">
          <Loader2 class="animate-spin text-muted-foreground" :size="24" />
        </div>
        <template v-else>
          <div
            v-for="(q, idx) in questions"
            :key="q.id"
            draggable="true"
            @dragstart="onDragStart($event, idx)"
            @drop="onDrop($event, idx)"
            @dragenter.prevent
            @dragover.prevent
            class="bg-card border rounded-lg p-4 transition-all relative border-border hover:border-primary/30"
          >
            <div class="flex items-start gap-3">
              <div class="text-muted-foreground/40 cursor-grab mt-1 shrink-0 hover:text-foreground">
                <GripVertical :size="14" />
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 mb-3">
                  <!-- Type Dropdown -->
                  <div class="relative inline-block">
                    <select
                      v-model="q.question_type"
                      class="border border-border rounded px-2 py-1 text-xs bg-background appearance-none pr-6 focus:outline-none focus:ring-1 focus:ring-primary/30 focus:border-primary font-medium flex items-center gap-1 text-muted-foreground"
                    >
                      <option v-for="t_type in questionTypes" :key="t_type" :value="t_type">{{ typeLabels[t_type] }}</option>
                    </select>
                    <ChevronDown :size="12" class="absolute right-2 top-1.5 text-muted-foreground pointer-events-none" />
                  </div>
                  
                  <!-- Required Toggle -->
                  <div class="flex items-center gap-2 cursor-pointer" @click="q.required = !q.required">
                    <button
                      type="button"
                      role="switch"
                      :aria-checked="q.required"
                      class="relative h-4 w-7 rounded-full transition-colors shrink-0"
                      :class="q.required ? 'bg-red-500' : 'bg-slate-300 dark:bg-slate-700'"
                    >
                      <span
                        class="block h-3 w-3 rounded-full bg-white shadow-sm transition-transform mt-0.5"
                        :class="q.required ? 'translate-x-[14px]' : 'translate-x-[2px]'"
                      />
                    </button>
                    <span class="text-[11px] font-medium transition-colors" :class="q.required ? 'text-red-500' : 'text-muted-foreground hover:text-foreground'">{{ t('evaluationBuilder.required') }}</span>
                  </div>
                </div>
                
                <input
                  v-model="q.question_text"
                  :placeholder="`New ${typeLabels[q.question_type]} Question`"
                  class="w-full bg-transparent border-0 border-b border-transparent hover:border-border focus:border-primary focus:ring-0 px-0 py-1 text-sm font-medium text-foreground mb-2 focus:outline-none"
                />

                <!-- Dynamic Options Editor -->
                <div v-if="['multiple_choice', 'multi_select'].includes(q.question_type)" class="mt-3 pl-2 border-l-2 border-muted">
                  <div class="space-y-2 mb-2">
                    <div v-for="(opt, oIdx) in q.options" :key="oIdx" class="flex items-center gap-2">
                      <div :class="['w-3.5 h-3.5 border border-border shrink-0', q.question_type === 'multi_select' ? 'rounded-sm' : 'rounded-full']"></div>
                      <input v-model="q.options[oIdx]" class="flex-1 py-1 px-2 text-sm h-8 bg-transparent border-0 border-b border-transparent hover:border-border focus:border-primary focus:outline-none" :placeholder="`Option ${oIdx + 1}`" />
                      <button @click="confirmRemoveOption(q, oIdx)" class="p-1 text-muted-foreground hover:text-red-500">
                        <X :size="14" />
                      </button>
                    </div>
                  </div>
                  <button @click="addOption(q)" class="text-xs text-primary font-medium flex items-center gap-1 hover:underline">
                    <Plus :size="12" /> Add Option
                  </button>
                </div>

                <!-- Preview -->
                <div v-if="q.question_type === 'five_star'" class="flex gap-1 mt-3">
                  <Star v-for="n in 5" :key="n" :size="18" class="text-muted-foreground/30" />
                </div>
                <div v-if="q.question_type === 'likert'" class="flex gap-1 mt-3">
                  <div v-for="(l, lIdx) in previewLikert" :key="lIdx" class="text-center">
                    <div class="w-8 h-8 border border-border rounded-full mx-auto mb-1" />
                    <div class="text-xs text-muted-foreground hidden sm:block" style="font-size: 9px; width: 40px;">{{ l }}</div>
                  </div>
                </div>
                <div v-if="q.question_type === 'numeric'" class="flex gap-1 mt-3">
                  <div v-for="n in 10" :key="n" class="w-6 h-6 border border-border rounded text-xs flex items-center justify-center text-muted-foreground">{{ n }}</div>
                </div>
                <div v-if="q.question_type === 'yes_no'" class="flex gap-2 mt-3">
                  <div class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground">{{ t('evaluationBuilder.yesPreview') }}</div>
                  <div class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground">{{ t('evaluationBuilder.noPreview') }}</div>
                </div>
                <div v-if="q.question_type === 'open_text'" class="mt-3 h-16 border border-dashed border-border rounded-md bg-muted/30" />
              </div>
              <div class="flex items-center gap-1 shrink-0 mt-1">
                <span class="text-xs text-muted-foreground mr-2">Q{{ idx + 1 }}</span>
                <button @click.stop="confirmDeleteQuestion(q)" class="p-1 text-muted-foreground/40 hover:text-red-500 transition-colors">
                  <Trash2 :size="16" />
                </button>
              </div>
            </div>
          </div>

          <button
            @click="addQuestion('open_text')"
            class="w-full flex items-center justify-center gap-2 py-4 border-2 border-dashed border-border rounded-lg text-sm text-muted-foreground hover:border-primary/50 hover:text-primary hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors"
          >
            <Plus :size="16" /> {{ t('evaluationBuilder.addQuestion') }}
          </button>

          <!-- Form Actions -->
          <div class="flex items-center justify-end gap-3 pt-6 mt-6 border-t border-border">
            <button type="button" @click="previewOpen = true" class="px-4 py-2 border border-border rounded-lg text-sm font-medium text-foreground hover:bg-muted transition-colors">
              {{ t('evaluationBuilder.preview') }}
            </button>
            <button type="button" @click="handleSave" :disabled="loading || saving" class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors flex items-center gap-2">
              <Loader2 v-if="saving" :size="16" class="animate-spin" />
              {{ saving ? 'Saving...' : (isEdit ? t('evaluationBuilder.save') : 'Create Template') }}
            </button>
          </div>
        </template>
      </div>

    <TemplatePreviewModal v-if="previewOpen" :template="{ name: formData.name, description: formData.description, questions }" @close="previewOpen = false" />

    <AppConfirmDialog
      v-model:open="confirmLeaveOpen"
      title="Unsaved Changes"
      description="You have unsaved changes. Are you sure you want to leave?"
      confirm-label="Leave"
      cancel-label="Stay"
      @confirm="onConfirmLeave"
      @cancel="onCancelLeave"
    />

    <AppConfirmDialog
      v-model:open="deleteQuestionOpen"
      :title="t('admin.evaluations.builder.deleteQuestionTitle', 'Delete Question')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doDeleteQuestion"
      @cancel="deleteQuestionOpen = false"
    >
      <template #description>
        Are you sure you want to delete <strong class="text-foreground">{{ deletingQuestion?.question_text || 'this question' }}</strong>?
      </template>
    </AppConfirmDialog>

    <AppConfirmDialog
      v-model:open="removeOptionOpen"
      :title="t('admin.evaluations.builder.removeOptionTitle', 'Remove Option')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doRemoveOption"
      @cancel="removeOptionOpen = false"
    >
      <template #description>
        Are you sure you want to remove the option <strong class="text-foreground">{{ deletingOptionName }}</strong>?
      </template>
    </AppConfirmDialog>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted } from 'vue';
import { useRoute, useRouter, onBeforeRouteLeave } from 'vue-router';
import { isEqual } from 'lodash-es';
import { Plus, Trash2, GripVertical, Star, ChevronDown, List, AlignLeft, Hash, CheckSquare, ToggleLeft, Loader2, AlertCircle, X } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import TemplatePreviewModal from './TemplatePreviewModal.vue';
import { useI18n } from '@/composables/useI18n';
import { useEvaluationTemplatesStore } from '@/stores/evaluationTemplates';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/utils/format';

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const store = useEvaluationTemplatesStore();
const auth = useAuthStore();
const ui = useUiStore();

const templateId = computed(() => route.params.id);
const isEdit = computed(() => !!templateId.value);
const errorMessage = ref(null);
const loading = ref(false);
const saving = ref(false);
const previewOpen = ref(false);
const saved = ref(false);
const originalFormData = ref(null);
const originalQuestions = ref(null);
const confirmLeaveOpen = ref(false);
let confirmLeaveResolve = null;

const deleteQuestionOpen = ref(false);
const deletingQuestion = ref(null);

const removeOptionOpen = ref(false);
const deletingOptionQuestion = ref(null);
const deletingOptionIndex = ref(null);
const deletingOptionName = computed(() => {
  if (!deletingOptionQuestion.value || deletingOptionIndex.value === null) return '';
  return deletingOptionQuestion.value.options[deletingOptionIndex.value] || `Option ${deletingOptionIndex.value + 1}`;
});

const dirty = computed(() => {
  if (!isEdit.value) {
    const hasContent = formData.value.name || formData.value.description || questions.value.length > 0;
    return hasContent && !saved.value;
  }
  if (saved.value) return false;
  if (!originalFormData.value) return false;
  return (
    !isEqual({ ...formData.value }, originalFormData.value) ||
    !isEqual(questions.value.map(simplifyQuestion), originalQuestions.value)
  );
});

function simplifyQuestion(q) {
  return {
    question_text: q.question_text,
    question_type: q.question_type,
    required: q.required,
    options: q.options ? [...q.options] : null,
  };
}

onBeforeRouteLeave(() => {
  if (dirty.value) {
    return new Promise((resolve) => {
      confirmLeaveResolve = resolve;
      confirmLeaveOpen.value = true;
    });
  }
  return true;
});

async function onConfirmLeave() {
  confirmLeaveOpen.value = false;
  await nextTick();
  confirmLeaveResolve?.(true);
  confirmLeaveResolve = null;
}

function onCancelLeave() {
  confirmLeaveResolve?.(false);
  confirmLeaveResolve = null;
}

const formData = ref({
  name: '',
  description: '',
  active: true,
});

const typeIcons = {
  five_star: Star,
  likert: List,
  numeric: Hash,
  yes_no: ToggleLeft,
  multiple_choice: List,
  multi_select: CheckSquare,
  open_text: AlignLeft,
};

const typeLabels = ref({
  five_star: 'Five-Star Rating',
  likert: 'Likert Scale',
  numeric: 'Numeric Scale',
  yes_no: 'Yes / No',
  multiple_choice: 'Multiple Choice',
  multi_select: 'Multi-Select',
  open_text: 'Open Text',
});

const previewLikert = computed(() => [
  t('evaluationBuilder.previewLikert.0'),
  t('evaluationBuilder.previewLikert.1'),
  t('evaluationBuilder.previewLikert.2'),
  t('evaluationBuilder.previewLikert.3'),
  t('evaluationBuilder.previewLikert.4'),
]);

const questionTypes = Object.keys(typeIcons);

const questions = ref([]);
const selected = ref(null);
const selectedQ = computed(() => questions.value.find(q => q.id === selected.value));

onMounted(async () => {
  if (isEdit.value) {
    loading.value = true;
    try {
      const template = await store.fetchTemplate(templateId.value);
      formData.value.name = template.name;
      formData.value.description = template.description || '';
      formData.value.active = template.active;
      if (template.questions && template.questions.length > 0) {
        questions.value = template.questions.map((q) => ({
          ...q,
          required: !!q.required,
          id: q.id || `q${Math.random()}`,
        }));
        selected.value = questions.value[0].id;
      }
      originalFormData.value = { ...formData.value };
      originalQuestions.value = questions.value.map(simplifyQuestion);
    } catch (err) {
      errorMessage.value = 'Failed to load template data.';
    } finally {
      loading.value = false;
    }
  } else {
    // defaults
    formData.value.office_id = null;
  }
});

let draggedItemIndex = null;

const onDragStart = (event, index) => {
  draggedItemIndex = index;
  event.dataTransfer.effectAllowed = 'move';
};

const onDrop = (event, index) => {
  if (draggedItemIndex === null || draggedItemIndex === index) return;
  const draggedItem = questions.value[draggedItemIndex];
  questions.value.splice(draggedItemIndex, 1);
  questions.value.splice(index, 0, draggedItem);
  draggedItemIndex = null;
  // reorder logic is handled visually, sort_order is mapped on save
};

const addQuestion = (type) => {
  const newQ = {
    id: `q${Date.now()}`,
    question_type: type,
    question_text: '',
    required: true,
    options: ['multiple_choice', 'multi_select'].includes(type) ? ['Option 1', 'Option 2'] : null,
  };
  questions.value.push(newQ);
  selected.value = newQ.id;
};

const setSelected = (id) => {
  selected.value = id;
};

const confirmDeleteQuestion = (q) => {
  deletingQuestion.value = q;
  deleteQuestionOpen.value = true;
};

const doDeleteQuestion = () => {
  if (!deletingQuestion.value) return;
  const id = deletingQuestion.value.id;
  questions.value = questions.value.filter(q => q.id !== id);
  if (selected.value === id) {
    selected.value = questions.value.length ? questions.value[0].id : null;
  }
  deleteQuestionOpen.value = false;
  deletingQuestion.value = null;
};

const addOption = (question) => {
  if (!question.options) question.options = [];
  question.options.push(`Option ${question.options.length + 1}`);
};

const confirmRemoveOption = (question, index) => {
  deletingOptionQuestion.value = question;
  deletingOptionIndex.value = index;
  removeOptionOpen.value = true;
};

const doRemoveOption = () => {
  if (!deletingOptionQuestion.value || deletingOptionIndex.value === null) return;
  deletingOptionQuestion.value.options.splice(deletingOptionIndex.value, 1);
  removeOptionOpen.value = false;
  deletingOptionQuestion.value = null;
  deletingOptionIndex.value = null;
};

const handleSave = async () => {
  errorMessage.value = null;
  
  if (!formData.value.name) {
    errorMessage.value = 'Template name is required.';
    return;
  }

  if (questions.value.length === 0) {
    errorMessage.value = 'Please add at least one question.';
    return;
  }
  
  const invalidQ = questions.value.find(q => !q.question_text || q.question_text.trim() === '');
  if (invalidQ) {
    errorMessage.value = 'All questions must have a question text.';
    selected.value = invalidQ.id;
    return;
  }

  const payload = {
    name: formData.value.name,
    description: formData.value.description,
    active: formData.value.active,
    questions: questions.value.map((q, idx) => ({
      question_text: q.question_text,
      question_type: q.question_type,
      options: ['multiple_choice', 'multi_select'].includes(q.question_type) ? q.options : null,
      required: q.required,
      sort_order: idx + 1,
    })),
  };

  saving.value = true;
  try {
    if (isEdit.value) {
      await store.updateTemplate(templateId.value, payload);
      ui.toastSuccess("Evaluation template updated successfully");
    } else {
      await store.createTemplate(payload);
      ui.toastSuccess("Evaluation template created successfully");
    }
    saved.value = true;
    router.push('/admin/evaluations');
  } catch (err) {
    const msg = apiErrorMessage(err, 'Failed to save template.');
    errorMessage.value = msg;
    ui.toastError(msg);
  } finally {
    saving.value = false;
  }
};
</script>
