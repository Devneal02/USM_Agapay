<template>
  <div class="app-page">
    <AppPageHeader
      :title="t('evaluationForm.title')"
      :subtitle="sampleTicket.title"
    >
      <template #actions>
        <button class="btn btn-ghost" @click="router.push('/dashboard')">
          <ArrowLeft :size="16" />
          {{ t('ticket.detail.back') }}
        </button>
      </template>
    </AppPageHeader>

    <div v-if="submitted" class="panel p-8 text-center max-w-xl mx-auto mt-6">
      <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <CheckCircle2 :size="32" class="text-emerald-600" />
      </div>
      <h2 class="text-2xl font-semibold tracking-tight text-foreground mb-2">{{ t('evaluationForm.submitted.title') }}</h2>
      <p class="text-muted-foreground text-sm mb-6">{{ t('evaluationForm.submitted.message', { id: sampleTicket.id }) }}</p>
      <button
        @click="router.push('/dashboard')"
        class="btn btn-primary"
      >
        {{ t('evaluationForm.backToDashboard') }}
      </button>
    </div>

    <div v-else class="max-w-3xl mx-auto mt-6">
      <section class="panel">
        <div class="panel-header">
          <h2 class="panel-title text-lg font-semibold">{{ t('ticket.detail.evaluation.title') }}</h2>
          <StatusPill v-if="ticket" :value="ticket.status" />
        </div>

        <div class="panel-body space-y-6">
          <div v-if="evaluations.loading" class="text-sm text-muted-foreground">{{ t('ticket.detail.evaluation.loading') }}</div>
          
          <div v-else-if="evaluations.template" class="space-y-6">
            <p class="text-sm text-muted-foreground text-pretty">
              {{ evaluations.template.description || t('ticket.detail.evaluation.fallbackDesc') }}
            </p>

            <div
              v-for="question in evaluations.template.questions"
              :key="question.id"
              class="form-field"
            >
              <label :for="`question-${question.id}`" class="form-label text-base font-semibold text-foreground">
                {{ question.question_text }}
                <span v-if="question.required" class="text-red-600 dark:text-red-400">*</span>
              </label>

              <div v-if="question.question_type === 'five_star'" class="flex flex-wrap gap-2 sm:gap-3">
                <button
                  v-for="rating in [1, 2, 3, 4, 5]"
                  :key="rating"
                  type="button"
                  :class="[
                    'rounded-full p-2.5 transition-all duration-200 cursor-pointer hover:scale-110',
                    Number(answers[question.id]) >= rating 
                      ? 'bg-amber-100 text-amber-500 shadow-sm dark:bg-amber-500/20' 
                      : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-amber-500',
                  ]"
                  :aria-label="t('ticket.detail.evaluation.starsAria', { rating })"
                  @click="answers[question.id] = rating"
                >
                  <Star :size="26" :fill="Number(answers[question.id]) >= rating ? 'currentColor' : 'none'" class="transition-colors" />
                </button>
              </div>

              <select
                v-else-if="['likert', 'multiple_choice', 'yes_no'].includes(question.question_type)"
                :id="`question-${question.id}`"
                v-model="answers[question.id]"
                class="select"
              >
                <option value="">{{ t('ticket.detail.evaluation.selectAnswer') }}</option>
                <option
                  v-for="option in optionsFor(question)"
                  :key="option"
                  :value="option"
                >
                  {{ option }}
                </option>
              </select>

              <div v-else-if="question.question_type === 'multi_select'" class="grid gap-2">
                <label
                  v-for="option in optionsFor(question)"
                  :key="option"
                  class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                  <input
                    type="checkbox"
                    :checked="multiValue(question.id).includes(option)"
                    @change="toggleMulti(question.id, option)"
                    class="rounded border-input text-primary focus:ring-primary"
                  >
                  <span class="text-foreground">{{ option }}</span>
                </label>
              </div>

              <input
                v-else-if="question.question_type === 'numeric'"
                :id="`question-${question.id}`"
                v-model.number="answers[question.id]"
                type="number"
                class="input"
                min="1"
                max="10"
              >

              <textarea
                v-else
                :id="`question-${question.id}`"
                v-model="answers[question.id]"
                class="textarea"
                :placeholder="t('ticket.detail.evaluation.writeResponse')"
              />
            </div>

            <div v-if="evaluationError" class="error-strip" role="alert">
              <AlertCircle :size="18" aria-hidden="true" />
              <span>{{ evaluationError }}</span>
            </div>

            <div class="pt-2">
              <button
                type="button"
                class="btn btn-primary"
                :disabled="evaluations.saving"
                @click="submitEvaluation"
              >
                <Send :size="16" aria-hidden="true" />
                {{ t('ticket.detail.evaluation.submit') }}
              </button>
            </div>
          </div>
          
          <div v-else class="warning-strip">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ evaluations.error || t('ticket.detail.evaluation.noTemplate') }}</span>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter, useRoute, onBeforeRouteLeave } from 'vue-router';
import { Star, CheckCircle2, ArrowLeft, Send, AlertCircle } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatusPill from '@/components/StatusPill.vue';
import { useI18n } from '@/composables/useI18n';
import { useTicketsStore } from '@/stores/tickets';
import { useEvaluationsStore } from '@/stores/evaluations';

const { t } = useI18n();
const router = useRouter();
const route = useRoute();

const ticketsStore = useTicketsStore();
const evaluationsStore = useEvaluationsStore();

const ticketId = computed(() => route.query.ticket_id);
const ticket = computed(() => ticketsStore.current);

const sampleTicket = computed(() => ({
  id: ticket.value?.id || '...',
  title: ticket.value?.service?.name || t('evaluationPrompt.demo.title'),
  office: ticket.value?.current_office?.name || t('evaluationPrompt.demo.office'),
}));

const answers = reactive({});
const submitted = ref(false);
const evaluations = reactive({
  loading: false,
  saving: false,
  error: null,
  template: computed(() => evaluationsStore.template)
});
const evaluationError = ref(null);

onBeforeRouteLeave((to, from, next) => {
  if (Object.keys(answers).length > 0 && !submitted.value) {
    const answer = window.confirm('You have unsaved evaluation answers. Are you sure you want to leave?');
    if (!answer) {
      next(false);
      return;
    }
  }
  next();
});

const optionsFor = (question) => {
  if (question.question_type === 'yes_no') return [t('common.yes'), t('common.no')];
  if (question.question_type === 'likert') {
      return [
          t('ticket.detail.evaluation.likert.stronglyDisagree'),
          t('ticket.detail.evaluation.likert.disagree'),
          t('ticket.detail.evaluation.likert.neutral'),
          t('ticket.detail.evaluation.likert.agree'),
          t('ticket.detail.evaluation.likert.stronglyAgree'),
      ];
  }
  if (!question.options) return [];
  if (Array.isArray(question.options)) return question.options;
  try {
    return JSON.parse(question.options);
  } catch {
    return [];
  }
};

const multiValue = (id) => {
  if (!answers[id]) return [];
  if (Array.isArray(answers[id])) return answers[id];
  return [answers[id]];
};

const toggleMulti = (id, option) => {
  const current = multiValue(id);
  if (current.includes(option)) {
    answers[id] = current.filter(o => o !== option);
  } else {
    answers[id] = [...current, option];
  }
};

const submitEvaluation = async () => {
  // Validate required
  if (evaluations.template && evaluations.template.questions) {
    for (const q of evaluations.template.questions) {
      if (q.required !== false && !answers[q.id]) {
        evaluationError.value = "Please answer all required questions.";
        return;
      }
      if (q.question_type === 'multi_select' && q.required !== false && (!answers[q.id] || answers[q.id].length === 0)) {
        evaluationError.value = "Please answer all required questions.";
        return;
      }
    }
  }

  evaluationError.value = null;
  evaluations.saving = true;
  
  try {
    await evaluationsStore.submitEvaluation(ticketId.value, { ...answers });
    submitted.value = true;
  } catch (err) {
    console.error(err);
    evaluationError.value = err.message || "Failed to submit evaluation";
  } finally {
    evaluations.saving = false;
  }
};

onMounted(async () => {
  if (!ticketId.value) {
    router.replace('/evaluations');
    return;
  }
  evaluations.loading = true;
  try {
    await Promise.all([
      ticketsStore.fetchTicket(ticketId.value),
      evaluationsStore.fetchTicketTemplate(ticketId.value)
    ]);
  } catch (e) {
    evaluations.error = e.response?.data?.message || evaluationsStore.error || "Could not load evaluation template.";
  } finally {
    evaluations.loading = false;
  }
});
</script>
