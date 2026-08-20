<template>
  <div class="app-page">
    <!-- Success State -->
    <Transition
      v-if="submitted"
      enter-active-class="transition-all duration-500 ease-out motion-reduce:transition-none"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
    >
      <div class="flex items-center justify-center min-h-[60vh] p-8">
        <div class="text-center max-w-sm">
          <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-500/10 rounded-full flex items-center justify-center mx-auto mb-4">
            <CheckCircle2 :size="32" class="text-emerald-600 dark:text-emerald-400" />
          </div>
          <h2 class="text-2xl md:text-3xl font-semibold tracking-tight text-foreground mb-2">{{ t('evaluationForm.submitted.title') }}</h2>
          <p class="text-muted-foreground text-sm mb-6">{{ t('evaluationForm.submitted.message', { id: ticketId }) }}</p>
          <button
            @click="router.push(auth.safeHome())"
            class="btn btn-primary shadow-sm"
          >
            <Home :size="14" aria-hidden="true" />
            {{ t('evaluationForm.backToDashboard') }}
          </button>
        </div>
      </div>
    </Transition>

    <!-- Loading State -->
    <div v-else-if="store.loading" class="flex items-center justify-center min-h-[60vh] p-8">
      <div class="text-center">
        <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4">
          <Loader2 :size="24" class="text-primary animate-spin" />
        </div>
        <p class="text-sm text-muted-foreground">{{ t('evaluationForm.loading', 'Loading evaluation form...') }}</p>
      </div>
    </div>

    <!-- Error / No Template State -->
    <div v-else-if="store.error" class="flex items-center justify-center min-h-[60vh] p-8">
      <div class="text-center max-w-md">
        <div class="w-16 h-16 bg-amber-100 dark:bg-amber-500/10 rounded-full flex items-center justify-center mx-auto mb-4">
          <FileX :size="32" class="text-amber-600 dark:text-amber-400" />
        </div>
        <h2 class="text-xl font-semibold tracking-tight text-foreground mb-2">{{ t('evaluationForm.errorTitle', 'Evaluation Unavailable') }}</h2>
        <p class="text-sm text-muted-foreground mb-6 text-pretty">{{ store.error }}</p>
        <div class="flex items-center justify-center gap-3">
          <button
            @click="router.back()"
            class="btn btn-ghost"
          >
            <ArrowLeft :size="14" aria-hidden="true" />
            {{ t('common.back') }}
          </button>
          <button
            @click="router.push(auth.safeHome())"
            class="btn btn-primary shadow-sm"
          >
            <Home :size="14" aria-hidden="true" />
            {{ t('evaluationForm.backToDashboard') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Evaluation Form -->
    <div v-else class="max-w-2xl mx-auto space-y-6">
      <AppPageHeader
        :kicker="t('evaluationForm.kicker')"
        :title="t('evaluationForm.title')"
        :subtitle="t('evaluationForm.subtitle', { id: ticketId, ticketTitle: ticketTitle, office: officeName })"
      />

      <section class="editorial-card px-5 py-4" style="animation-delay: 0ms;">
        <div class="flex items-center gap-3">
          <div class="flex-1 h-2 bg-muted rounded-full overflow-hidden">
            <div
              class="h-full bg-primary rounded-full transition-all duration-500 ease-out motion-reduce:transition-none"
              :style="{ width: `${progress}%` }"
            />
          </div>
          <span class="font-mono-tabular text-xs text-muted-foreground shrink-0">{{ t('evaluationForm.progress', { answered: answeredCount, total: questions.length }) }}</span>
        </div>
      </section>

      <div class="space-y-4">
        <section
          v-for="(q, i) in questions"
          :key="q.id"
          class="editorial-card p-5"
          :style="{ animationDelay: `${80 + i * 70}ms` }"
        >
          <div class="flex items-start gap-3 mb-4">
            <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center shrink-0 mt-0.5">
              <span class="font-mono-tabular text-xs font-semibold text-primary">{{ i + 1 }}</span>
            </div>
            <p class="text-base font-medium text-foreground leading-snug">{{ q.question_text }}</p>
            <span v-if="!q.required" class="text-xs text-muted-foreground ml-auto shrink-0">{{ t('common.optional') }}</span>
          </div>

          <div v-if="q.question_type === 'five_star'" class="flex gap-2 pl-9 items-center">
            <button
              v-for="n in 5"
              :key="n"
              @click="setAnswer(q.id, n)"
              @mouseenter="hoveredStar[q.id] = n"
              @mouseleave="hoveredStar[q.id] = 0"
              @focus="hoveredStar[q.id] = n"
              @blur="hoveredStar[q.id] = 0"
              type="button"
              :aria-label="t('evaluationForm.star.ariaLabel', { n })"
              :aria-pressed="answers[q.id] === n"
              class="transition-all duration-150 hover:scale-110 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300/50 rounded"
            >
              <Star
                :size="32"
                :class="[
                  'transition-all duration-200 ease-out motion-reduce:transition-none',
                  isStarActive(q.id, n) ? 'text-amber-400 fill-amber-400' : 'text-muted-foreground/30',
                  !isStarActive(q.id, n) && (hoveredStar[q.id] || 0) >= n ? 'text-amber-300 scale-110 motion-reduce:scale-100' : '',
                ]"
              />
            </button>
          </div>

          <div v-else-if="q.question_type === 'likert'" class="pl-9">
            <div class="flex gap-2 flex-wrap">
              <button
                v-for="(label, idx) in likertLabels"
                :key="label"
                @click="setAnswer(q.id, idx + 1)"
                :class="['flex-1 min-w-[80px] flex flex-col items-center gap-1 py-2 px-1 border rounded-lg transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', answers[q.id] === idx + 1 ? 'border-primary bg-emerald-50 dark:bg-emerald-500/10' : 'border-border hover:border-primary/40']"
              >
                <div :class="['w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all duration-200', answers[q.id] === idx + 1 ? 'border-primary bg-primary scale-110 motion-reduce:scale-100' : 'border-border']">
                  <div v-if="answers[q.id] === idx + 1" class="w-2 h-2 bg-card rounded-full" />
                </div>
                <span class="text-center leading-snug text-muted-foreground text-xs">{{ label }}</span>
              </button>
            </div>
          </div>

          <div v-else-if="q.question_type === 'numeric'" class="pl-9">
            <div class="flex gap-1.5 flex-wrap">
              <button
                v-for="n in 10"
                :key="n"
                @click="setAnswer(q.id, n)"
                :class="['w-10 h-10 rounded-lg border font-medium text-sm transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', answers[q.id] === n ? 'border-primary bg-primary text-white scale-110 motion-reduce:scale-100' : 'border-border text-muted-foreground hover:border-primary/40 hover:bg-emerald-50 dark:hover:bg-emerald-500/10']"
              >
                {{ n }}
              </button>
            </div>
            <div class="flex justify-between text-xs text-muted-foreground mt-1">
              <span>{{ t('evaluationForm.numeric.verySlow') }}</span><span>{{ t('evaluationForm.numeric.veryFast') }}</span>
            </div>
          </div>

          <div v-else-if="q.question_type === 'yes_no'" class="flex gap-3 pl-9">
            <button
              v-for="opt in yesNoOptions"
              :key="opt"
              @click="setAnswer(q.id, opt)"
              :class="['px-8 py-2.5 rounded-lg border font-medium text-sm transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', answers[q.id] === opt ? (opt === t('common.yes') ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-red-300 bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-300') : 'border-border text-muted-foreground hover:bg-muted']"
            >
              {{ opt }}
            </button>
          </div>

          <div v-else-if="q.question_type === 'multiple_choice'" class="pl-9">
            <div class="flex flex-col gap-2">
              <button
                v-for="opt in (q.options || [])"
                :key="opt"
                @click="setAnswer(q.id, opt)"
                :class="['text-left px-4 py-2.5 rounded-lg border text-sm transition-all duration-150 hover:scale-[1.02] active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', answers[q.id] === opt ? 'border-primary bg-primary/5 text-primary font-medium' : 'border-border text-muted-foreground hover:border-primary/40']"
              >
                {{ opt }}
              </button>
            </div>
          </div>

          <div v-else-if="q.question_type === 'multi_select'" class="pl-9">
            <div class="flex flex-col gap-2">
              <button
                v-for="opt in (q.options || [])"
                :key="opt"
                @click="toggleMultiSelect(q.id, opt)"
                :class="['text-left px-4 py-2.5 rounded-lg border text-sm transition-all duration-150 hover:scale-[1.02] active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', isMultiSelected(q.id, opt) ? 'border-primary bg-primary/5 text-primary font-medium' : 'border-border text-muted-foreground hover:border-primary/40']"
              >
                <div class="flex items-center gap-2">
                  <div :class="['w-4 h-4 rounded border-2 flex items-center justify-center', isMultiSelected(q.id, opt) ? 'border-primary bg-primary' : 'border-border']">
                    <div v-if="isMultiSelected(q.id, opt)" class="w-2 h-0.5 bg-card rotate-45 origin-center" />
                  </div>
                  <span>{{ opt }}</span>
                </div>
              </button>
            </div>
          </div>

          <div v-else-if="q.question_type === 'open_text'" class="pl-9">
            <textarea
              :value="answers[q.id] || ''"
              @input="setAnswer(q.id, $event.target.value)"
              :placeholder="t('evaluationForm.text.placeholder')"
              :rows="4"
              class="textarea resize-none"
            />
          </div>
        </section>
      </div>

      <div class="flex items-center justify-between pt-2" style="animation-delay: 480ms;">
        <button
          @click="router.back()"
          class="btn btn-ghost"
        >
          <ArrowLeft :size="14" aria-hidden="true" />
          {{ t('common.cancel') }}
        </button>
        <button
          @click="handleSubmit"
          :disabled="!canSubmit || isSubmitting"
          class="btn btn-primary shadow-sm disabled:opacity-40"
        >
          <template v-if="isSubmitting">
            <Loader2 :size="14" class="animate-spin" aria-hidden="true" />
            {{ t('evaluationForm.submitting') }}
          </template>
          <template v-else>
            <Send :size="14" aria-hidden="true" />
            {{ t('evaluationForm.submit') }}
          </template>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Star, CheckCircle2, FileX, ArrowLeft, Home, Send, Loader2 } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useI18n } from '@/composables/useI18n';
import { useEvaluationsStore } from '@/stores/evaluations';
import { useAuthStore } from '@/stores/auth';

const { t } = useI18n();
const router = useRouter();
const route = useRoute();
const store = useEvaluationsStore();
const auth = useAuthStore();

const ticketId = route.params.id;
const ticketTitle = computed(() => store.template?._ticketContext?.service_name || '');
const officeName = computed(() => store.template?._ticketContext?.office_name || store.template?.office?.name || '');
const questions = computed(() => store.template?.questions || []);

const answers = reactive({});
const multiSelectValues = reactive({});
const submitted = ref(false);
const isSubmitting = ref(false);
const hoveredStar = reactive({});

const likertLabels = computed(() => [
  t('evaluationForm.likert.0'),
  t('evaluationForm.likert.1'),
  t('evaluationForm.likert.2'),
  t('evaluationForm.likert.3'),
  t('evaluationForm.likert.4'),
]);

const yesNoOptions = computed(() => [t('common.yes'), t('common.no')]);

const setAnswer = (id, value) => {
  answers[id] = value;
};

const isStarActive = (id, n) => {
  const hovered = hoveredStar[id] || 0;
  const selected = answers[id] || 0;
  return n <= Math.max(hovered, selected);
};

const toggleMultiSelect = (id, opt) => {
  if (!multiSelectValues[id]) {
    multiSelectValues[id] = [];
  }
  const idx = multiSelectValues[id].indexOf(opt);
  if (idx === -1) {
    multiSelectValues[id].push(opt);
  } else {
    multiSelectValues[id].splice(idx, 1);
  }
  answers[id] = multiSelectValues[id];
};

const isMultiSelected = (id, opt) => {
  return (multiSelectValues[id] || []).includes(opt);
};

const answeredCount = computed(() => Object.keys(answers).length);
const requiredCount = computed(() => questions.value.filter(q => q.required).length);
const canSubmit = computed(() => {
  const requiredAnswered = questions.value
    .filter(q => q.required)
    .every(q => {
      const val = answers[q.id];
      if (q.question_type === 'multi_select') {
        return Array.isArray(val) && val.length > 0;
      }
      return val !== undefined && val !== null && val !== '';
    });
  return requiredAnswered;
});
const progress = computed(() => {
  const total = questions.value.length;
  if (total === 0) return 0;
  return Math.round((answeredCount.value / total) * 100);
});

const handleSubmit = async () => {
  if (!canSubmit.value) return;
  isSubmitting.value = true;
  try {
    await store.submitEvaluation(ticketId, { ...answers });
    submitted.value = true;
  } catch (err) {
    // Error is stored in store.error
  } finally {
    isSubmitting.value = false;
  }
};

onMounted(async () => {
  try {
    await store.fetchTicketTemplate(ticketId);
  } catch (err) {
    // Error is stored in store.error
  }
});
</script>
