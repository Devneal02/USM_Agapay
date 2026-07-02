<template>
  <div class="p-6 max-w-[1400px] mx-auto">
    <AppPageHeader
      :title="t('evaluationBuilder.title')"
      :subtitle="t('evaluationBuilder.subtitle')"
    >
      <template #actions>
        <button class="px-3 py-2 border border-border rounded-lg text-sm text-muted-foreground hover:bg-muted transition-colors">{{ t('evaluationBuilder.preview') }}</button>
        <button @click="handleSave" class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors">
          {{ saved ? t('evaluationBuilder.saved') : t('evaluationBuilder.save') }}
        </button>
      </template>
    </AppPageHeader>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
      <!-- Question Types Palette -->
      <div class="bg-card border border-border rounded-lg p-4">
        <SectionLabel tag="h3" mb="3">{{ t('evaluationBuilder.questionTypesLabel') }}</SectionLabel>
        <div class="space-y-1">
          <button
            v-for="type in questionTypes"
            :key="type"
            @click="addQuestion(type)"
            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-foreground hover:bg-emerald-50 dark:bg-emerald-500/10 hover:text-emerald-700 transition-colors group"
          >
            <span class="text-muted-foreground group-hover:text-emerald-600">
              <component :is="typeIcons[type]" :size="14" />
            </span>
            {{ typeLabels[type] }}
            <Plus :size="12" class="ml-auto text-muted-foreground group-hover:text-emerald-600" />
          </button>
        </div>
      </div>

      <!-- Question List + Canvas -->
      <div class="lg:col-span-2 space-y-3">
        <div class="bg-card border border-border rounded-lg p-3 mb-1">
          <input
            :value="t('evaluationBuilder.sampleQuestions.q1')"
            class="w-full text-base font-semibold text-foreground outline-none border-b border-transparent focus:border-border pb-1 mb-2"
          />
          <input
            :value="t('evaluationBuilder.sampleQuestions.q2')"
            class="w-full text-sm text-muted-foreground outline-none"
          />
        </div>

        <div
          v-for="(q, idx) in questions"
          :key="q.id"
          @click="setSelected(q.id)"
          :class="['bg-card border rounded-lg p-4 cursor-pointer transition-all', selected === q.id ? 'border-primary ring-2 ring-primary/20' : 'border-border hover:border-primary/30']"
        >
          <div class="flex items-start gap-3">
            <div class="text-muted-foreground/40 cursor-grab mt-0.5 shrink-0">
              <GripVertical :size="14" />
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 mb-2">
                <span class="text-xs px-1.5 py-0.5 bg-muted rounded text-muted-foreground flex items-center gap-1">
                  <component :is="typeIcons[q.type]" :size="14" />
                  {{ typeLabels[q.type] }}
                </span>
                <span v-if="q.required" class="text-xs text-red-500 font-medium">{{ t('evaluationBuilder.required') }}</span>
              </div>
              <div class="text-sm text-foreground">{{ q.label }}</div>

              <!-- Preview -->
              <div v-if="q.type === 'star'" class="flex gap-1 mt-2">
                <Star v-for="n in 5" :key="n" :size="18" class="text-muted-foreground/30" />
              </div>
              <div v-if="q.type === 'likert'" class="flex gap-1 mt-2">
                <div v-for="(l, lIdx) in previewLikert" :key="lIdx" class="text-center">
                  <div class="w-8 h-8 border border-border rounded-full mx-auto mb-1" />
                  <div class="text-xs text-muted-foreground hidden sm:block" style="font-size: 9px; width: 40px;">{{ l }}</div>
                </div>
              </div>
              <div v-if="q.type === 'numeric'" class="flex gap-1 mt-2">
                <div v-for="n in 10" :key="n" class="w-6 h-6 border border-border rounded text-xs flex items-center justify-center text-muted-foreground">{{ n }}</div>
              </div>
              <div v-if="q.type === 'yesno'" class="flex gap-2 mt-2">
                <div class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground">{{ t('evaluationBuilder.yesPreview') }}</div>
                <div class="px-4 py-1.5 border border-border rounded-md text-sm text-muted-foreground">{{ t('evaluationBuilder.noPreview') }}</div>
              </div>
              <div v-if="q.type === 'text'" class="mt-2 h-16 border border-dashed border-border rounded-md bg-muted/30" />
            </div>
            <div class="flex items-center gap-1 shrink-0">
              <span class="text-xs text-muted-foreground">{{ idx + 1 }}</span>
              <button @click.stop="deleteQuestion(q.id)" class="p-1 text-muted-foreground/40 hover:text-red-500 transition-colors">
                <Trash2 :size="13" />
              </button>
            </div>
          </div>
        </div>

        <button
          @click="addQuestion('text')"
          class="w-full flex items-center justify-center gap-2 py-3 border-2 border-dashed border-border rounded-lg text-sm text-muted-foreground hover:border-primary/50 hover:text-primary hover:bg-emerald-50 dark:bg-emerald-500/10/30 transition-colors"
        >
          <Plus :size="14" /> {{ t('evaluationBuilder.addQuestion') }}
        </button>
      </div>

      <!-- Properties Panel -->
      <div class="bg-card border border-border rounded-lg p-4">
        <SectionLabel tag="h3" mb="3">{{ t('evaluationBuilder.propertiesLabel') }}</SectionLabel>
        <div v-if="selectedQ" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-foreground mb-1.5">{{ t('evaluationBuilder.questionText') }}</label>
            <textarea
              v-model="selectedQ.label"
              :placeholder="`New ${typeLabels[selectedQ.type]} Question`"
              rows="3"
              class="w-full border border-border rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary"
            ></textarea>
          </div>
          <div>
            <label class="block text-xs font-medium text-foreground mb-1.5">{{ t('evaluationBuilder.questionType') }}</label>
            <div class="relative">
              <select
                v-model="selectedQ.type"
                class="w-full border border-border rounded-lg px-3 py-2.5 text-sm bg-card appearance-none pr-8 focus:outline-none"
              >
                <option v-for="t_type in questionTypes" :key="t_type" :value="t_type">{{ typeLabels[t_type] }}</option>
              </select>
              <ChevronDown :size="12" class="absolute right-3 top-3 text-muted-foreground pointer-events-none" />
            </div>
          </div>
          <div class="flex items-center justify-between py-2 border-t border-border">
            <label class="text-sm text-foreground">{{ t('evaluationBuilder.required') }}</label>
            <button
              @click="selectedQ.required = !selectedQ.required"
              :class="['w-10 h-5 rounded-full transition-colors relative', selectedQ.required ? 'bg-primary' : 'bg-muted']"
            >
              <div :class="['absolute top-0.5 w-4 h-4 bg-card rounded-full shadow transition-transform', selectedQ.required ? 'translate-x-5' : 'translate-x-0.5']" />
            </button>
          </div>
          <button
            @click="deleteQuestion(selectedQ.id)"
            class="w-full flex items-center justify-center gap-2 py-2 text-red-500 border border-red-200 dark:border-red-500/20 rounded-lg text-sm hover:bg-red-50 dark:bg-red-500/10 transition-colors"
          >
            <Trash2 :size="13" /> {{ t('evaluationBuilder.deleteQuestion') }}
          </button>
        </div>
        <div v-else class="text-center py-8 text-muted-foreground">
          <AlignLeft :size="24" class="mx-auto mb-2 opacity-30" />
          <p class="text-xs">{{ t('evaluationBuilder.selectToEdit') }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Plus, Trash2, GripVertical, Star, ChevronDown, List, AlignLeft, Hash, CheckSquare, ToggleLeft } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const typeIcons = {
  star: Star,
  likert: List,
  numeric: Hash,
  yesno: ToggleLeft,
  choice: List,
  multiselect: CheckSquare,
  text: AlignLeft,
};

// Map each question type to a translated label. t() returns the raw key
// when a translation is missing, so missing values are easy to spot.
const typeLabels = computed(() => ({
  star: t('evaluationBuilder.typeLabels.star'),
  likert: t('evaluationBuilder.typeLabels.likert'),
  numeric: t('evaluationBuilder.typeLabels.numeric'),
  yesno: t('evaluationBuilder.typeLabels.yesno'),
  choice: t('evaluationBuilder.typeLabels.choice'),
  multiselect: t('evaluationBuilder.typeLabels.multiselect'),
  text: t('evaluationBuilder.typeLabels.text'),
}));

// Likert preview row uses the same five-option scale as the form view.
const previewLikert = computed(() => [
  t('evaluationBuilder.previewLikert.0'),
  t('evaluationBuilder.previewLikert.1'),
  t('evaluationBuilder.previewLikert.2'),
  t('evaluationBuilder.previewLikert.3'),
  t('evaluationBuilder.previewLikert.4'),
]);

const questionTypes = Object.keys(typeIcons);

const questions = ref([
  { id: 'q1', type: 'star', label: t('evaluationBuilder.sampleQuestions.q1'), required: true },
  { id: 'q2', type: 'likert', label: t('evaluationBuilder.sampleQuestions.q2'), required: true },
  { id: 'q3', type: 'numeric', label: t('evaluationBuilder.sampleQuestions.q3'), required: true },
  { id: 'q4', type: 'yesno', label: t('evaluationBuilder.sampleQuestions.q4'), required: false },
  { id: 'q5', type: 'text', label: t('evaluationBuilder.sampleQuestions.q5'), required: false },
]);

const selected = ref('q1');
const saved = ref(false);

const selectedQ = computed(() => questions.value.find(q => q.id === selected.value));

const addQuestion = (type) => {
  const newQ = {
    id: `q${Date.now()}`,
    type,
    label: '',
    required: false,
  };
  questions.value.push(newQ);
  selected.value = newQ.id;
};

const setSelected = (id) => {
  selected.value = id;
};

const deleteQuestion = (id) => {
  questions.value = questions.value.filter(q => q.id !== id);
  if (selected.value === id) {
    selected.value = null;
  }
};

const handleSave = () => {
  saved.value = true;
  setTimeout(() => saved.value = false, 2000);
};
</script>
