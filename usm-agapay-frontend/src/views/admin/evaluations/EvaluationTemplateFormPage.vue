<template>
  <div class="p-6 max-w-[1400px] mx-auto">
    <AppPageHeader
      :title="t('evaluationBuilder.title')"
      :subtitle="t('evaluationBuilder.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          @click="previewOpen = true"
          class="px-3 py-2 border border-border rounded-lg text-sm text-muted-foreground hover:bg-muted transition-colors"
        >
          {{ t("evaluationBuilder.preview") }}
        </button>
        <button
          type="button"
          @click="handleSave"
          :disabled="loading || saving"
          class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors flex items-center gap-2"
        >
          <Loader2 v-if="saving" :size="16" class="animate-spin" />
          {{
            saving
              ? "Saving..."
              : isEdit
                ? t("evaluationBuilder.save")
                : "Create Template"
          }}
        </button>
      </template>
    </AppPageHeader>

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
            <label class="block text-xs font-medium text-foreground mb-1"
              >Name <span class="text-red-500">*</span></label
            >
            <input
              v-model="formData.name"
              placeholder="e.g. Standard Service Evaluation"
              class="input"
            />
          </div>
          <div>
            <label class="block text-xs font-medium text-foreground mb-1"
              >Description</label
            >
            <textarea
              v-model="formData.description"
              placeholder="Optional description"
              rows="2"
              class="textarea"
            ></textarea>
          </div>
          <div class="flex items-center mt-2">
            <label
              class="flex items-center gap-2 text-sm text-foreground cursor-pointer"
            >
              <input
                type="checkbox"
                v-model="formData.active"
                class="rounded border-border text-primary focus:ring-primary"
              />
              Active (available for use)
            </label>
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
            <div
              class="text-muted-foreground/40 cursor-grab mt-1 shrink-0 hover:text-foreground"
            >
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
                    <option
                      v-for="t_type in questionTypes"
                      :key="t_type"
                      :value="t_type"
                    >
                      {{ typeLabels[t_type] }}
                    </option>
                  </select>
                  <ChevronDown
                    :size="12"
                    class="absolute right-2 top-1.5 text-muted-foreground pointer-events-none"
                  />
                </div>

                <!-- Required Toggle -->
                <label
                  class="flex items-center gap-1.5 text-xs font-medium cursor-pointer text-muted-foreground hover:text-foreground"
                >
                  <input
                    type="checkbox"
                    v-model="q.required"
                    class="rounded border-border text-primary focus:ring-primary"
                  />
                  <span :class="q.required ? 'text-red-500' : ''">{{
                    t("evaluationBuilder.required")
                  }}</span>
                </label>
              </div>

              <input
                v-model="q.question_text"
                :placeholder="`New ${typeLabels[q.question_type]} Question`"
                class="w-full bg-transparent border-0 border-b border-transparent hover:border-border focus:border-primary focus:ring-0 px-0 py-1 text-sm font-medium text-foreground mb-2 focus:outline-none"
              />

              <!-- Dynamic Options Editor -->
              <div
                v-if="
                  ['multiple_choice', 'multi_select'].includes(q.question_type)
                "
                class="mt-3 pl-2 border-l-2 border-muted"
              >
                <div class="space-y-2 mb-2">
                  <div
                    v-for="(opt, oIdx) in q.options"
                    :key="oIdx"
                    class="flex items-center gap-2"
                  >
                    <div
                      :class="[
                        'w-3.5 h-3.5 border border-border shrink-0',
                        q.question_type === 'multi_select'
                          ? 'rounded-sm'
                          : 'rounded-full',
                      ]"
                    ></div>
                    <input
                      v-model="q.options[oIdx]"
                      class="flex-1 py-1 px-2 text-sm h-8 bg-transparent border-0 border-b border-transparent hover:border-border focus:border-primary focus:outline-none"
                      :placeholder="`Option ${oIdx + 1}`"
                    />
                    <button
                      @click="removeOption(q, oIdx)"
                      class="p-1 text-muted-foreground hover:text-red-500"
                    >
                      <X :size="14" />
                    </button>
                  </div>
                </div>
                <button
                  @click="addOption(q)"
                  class="text-xs text-primary font-medium flex items-center gap-1 hover:underline"
                >
                  <Plus :size="12" /> Add Option
                </button>
              </div>

              <!-- Preview -->
              <div
                v-if="q.question_type === 'five_star'"
                class="flex gap-1 mt-3"
              >
                <Star
                  v-for="n in 5"
                  :key="n"
                  :size="18"
                  class="text-muted-foreground/30"
                />
              </div>
              <div v-if="q.question_type === 'likert'" class="flex gap-1 mt-3">
                <div
                  v-for="(l, lIdx) in previewLikert"
                  :key="lIdx"
                  class="text-center"
                >
                  <div
                    class="w-8 h-8 border border-border rounded-full mx-auto mb-1"
                  />
                  <div
                    class="text-xs text-muted-foreground hidden sm:block"
                    style="font-size: 9px; width: 40px"
                  >
                    {{ l }}
                  </div>
                </div>
              </div>
              <div v-if="q.question_type === 'numeric'" class="flex gap-1 mt-3">
                <div
                  v-for="n in 10"
                  :key="n"
                  class="w-6 h-6 border border-border rounded text-xs flex items-center justify-center text-muted-foreground"
                >
                  {{ n }}
                </div>
              </div>
              <div v-if="q.question_type === 'yes_no'" class="flex gap-2 mt-3">
                <div
                  class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground"
                >
                  {{ t("evaluationBuilder.yesPreview") }}
                </div>
                <div
                  class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground"
                >
                  {{ t("evaluationBuilder.noPreview") }}
                </div>
              </div>
              <div
                v-if="q.question_type === 'open_text'"
                class="mt-3 h-16 border border-dashed border-border rounded-md bg-muted/30"
              />
            </div>
            <div class="flex items-center gap-1 shrink-0 mt-1">
              <span class="text-xs text-muted-foreground mr-2"
                >Q{{ idx + 1 }}</span
              >
              <button
                @click.stop="deleteQuestion(q.id)"
                class="p-1 text-muted-foreground/40 hover:text-red-500 transition-colors"
              >
                <Trash2 :size="16" />
              </button>
            </div>
          </div>
        </div>

        <button
          @click="addQuestion('open_text')"
          class="w-full flex items-center justify-center gap-2 py-4 border-2 border-dashed border-border rounded-lg text-sm text-muted-foreground hover:border-primary/50 hover:text-primary hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors"
        >
          <Plus :size="16" /> {{ t("evaluationBuilder.addQuestion") }}
        </button>
      </template>
    </div>

    <TemplatePreviewModal
      v-if="previewOpen"
      :template="{
        name: formData.name,
        description: formData.description,
        questions,
      }"
      @close="previewOpen = false"
    />

    <AppConfirmDialog
      v-model:open="confirmLeaveOpen"
      title="Unsaved Changes"
      description="You have unsaved changes. Are you sure you want to leave?"
      confirm-label="Leave"
      cancel-label="Stay"
      @confirm="onConfirmLeave"
      @cancel="onCancelLeave"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter, onBeforeRouteLeave } from "vue-router";
import {
  Plus,
  Trash2,
  GripVertical,
  Star,
  ChevronDown,
  List,
  AlignLeft,
  Hash,
  CheckSquare,
  ToggleLeft,
  Loader2,
  AlertCircle,
  X,
} from "lucide-vue-next";
import AppPageHeader from "@/components/AppPageHeader.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import SectionLabel from "@/components/SectionLabel.vue";
import TemplatePreviewModal from "./TemplatePreviewModal.vue";
import { useI18n } from "@/composables/useI18n";
import { useEvaluationTemplatesStore } from "@/stores/evaluationTemplates";
import { useAuthStore } from "@/stores/auth";
import { apiErrorMessage } from "@/utils/format";

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const store = useEvaluationTemplatesStore();
const auth = useAuthStore();

const templateId = computed(() => route.params.id);
const isEdit = computed(() => !!templateId.value);
const errorMessage = ref(null);
const loading = ref(false);
const saving = ref(false);
const previewOpen = ref(false);
const saved = ref(false);
const originalFormDataJson = ref(null);
const originalQuestionsJson = ref(null);
const confirmLeaveOpen = ref(false);
let pendingNavigation = null;

const dirty = computed(() => {
  if (!isEdit.value) {
    const hasContent =
      formData.value.name ||
      formData.value.description ||
      questions.value.length > 0;
    return hasContent && !saved.value;
  }
  if (saved.value) return false;
  if (!originalFormDataJson.value) return false;
  return (
    JSON.stringify({ ...formData.value }) !== originalFormDataJson.value ||
    JSON.stringify(questions.value.map(simplifyQuestion)) !==
      originalQuestionsJson.value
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

onBeforeRouteLeave((_to, _from, next) => {
  if (dirty.value) {
    pendingNavigation = next;
    confirmLeaveOpen.value = true;
    return;
  }
  next();
});

function onConfirmLeave() {
  confirmLeaveOpen.value = false;
  setTimeout(() => {
    pendingNavigation?.();
    pendingNavigation = null;
  }, 150);
}

function onCancelLeave() {
  pendingNavigation?.(false);
  pendingNavigation = null;
}

const formData = ref({
  name: "",
  description: "",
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
  five_star: "Five-Star Rating",
  likert: "Likert Scale",
  numeric: "Numeric Scale",
  yes_no: "Yes / No",
  multiple_choice: "Multiple Choice",
  multi_select: "Multi-Select",
  open_text: "Open Text",
});

const previewLikert = computed(() => [
  t("evaluationBuilder.previewLikert.0"),
  t("evaluationBuilder.previewLikert.1"),
  t("evaluationBuilder.previewLikert.2"),
  t("evaluationBuilder.previewLikert.3"),
  t("evaluationBuilder.previewLikert.4"),
]);

const questionTypes = Object.keys(typeIcons);

const questions = ref([]);
const selected = ref(null);
const selectedQ = computed(() =>
  questions.value.find((q) => q.id === selected.value),
);

onMounted(async () => {
  if (isEdit.value) {
    loading.value = true;
    try {
      const template = await store.fetchTemplate(templateId.value);
      formData.value.name = template.name;
      formData.value.description = template.description || "";
      formData.value.active = template.active;
      if (template.questions && template.questions.length > 0) {
        questions.value = template.questions.map((q) => ({
          ...q,
          required: !!q.required,
          id: q.id || `q${Math.random()}`,
        }));
        selected.value = questions.value[0].id;
      }
      originalFormDataJson.value = JSON.stringify({ ...formData.value });
      originalQuestionsJson.value = JSON.stringify(
        questions.value.map(simplifyQuestion),
      );
    } catch (err) {
      errorMessage.value = "Failed to load template data.";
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
  event.dataTransfer.effectAllowed = "move";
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
    question_text: "",
    required: true,
    options: ["multiple_choice", "multi_select"].includes(type)
      ? ["Option 1", "Option 2"]
      : null,
  };
  questions.value.push(newQ);
  selected.value = newQ.id;
};

const setSelected = (id) => {
  selected.value = id;
};

const deleteQuestion = (id) => {
  questions.value = questions.value.filter((q) => q.id !== id);
  if (selected.value === id) {
    selected.value = questions.value.length ? questions.value[0].id : null;
  }
};

const addOption = (question) => {
  if (!question.options) question.options = [];
  question.options.push(`Option ${question.options.length + 1}`);
};

const removeOption = (question, index) => {
  question.options.splice(index, 1);
};

const handleSave = async () => {
  errorMessage.value = null;

  if (!formData.value.name) {
    errorMessage.value = "Template name is required.";
    return;
  }

  if (questions.value.length === 0) {
    errorMessage.value = "Please add at least one question.";
    return;
  }

  const invalidQ = questions.value.find(
    (q) => !q.question_text || q.question_text.trim() === "",
  );
  if (invalidQ) {
    errorMessage.value = "All questions must have a question text.";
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
      options: ["multiple_choice", "multi_select"].includes(q.question_type)
        ? q.options
        : null,
      required: q.required,
      sort_order: idx + 1,
    })),
  };

  saving.value = true;
  try {
    if (isEdit.value) {
      await store.updateTemplate(templateId.value, payload);
    } else {
      await store.createTemplate(payload);
    }
    saved.value = true;
    router.push("/admin/evaluations");
  } catch (err) {
    errorMessage.value = apiErrorMessage(err, "Failed to save template.");
  } finally {
    saving.value = false;
  }
};
</script>
