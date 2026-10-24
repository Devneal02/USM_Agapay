<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Admin"
      title="Evaluation Result Detail"
      :subtitle="evaluation ? `Ticket #${evaluation.ticket_id.split('-')[0]} - ${evaluation.template?.name || 'Template'}` : 'Loading...'"
      show-back
    >

    </AppPageHeader>

    <!-- Loading State -->
    <div v-if="store.loading" class="flex justify-center p-12">
      <Loader2 :size="32" class="animate-spin text-primary" />
    </div>

    <!-- Error State -->
    <div v-else-if="store.error" class="error-strip" role="alert">
      <AlertCircle :size="18" />
      <span>{{ store.error }}</span>
    </div>

    <div v-else-if="evaluation" class="grid gap-4 sm:gap-6 md:grid-cols-3 mt-4 sm:mt-6">
      <!-- Left Column: Details -->
      <div class="space-y-6">
        <div class="panel p-3.5 sm:p-5">
          <h3 class="text-sm font-semibold text-foreground mb-4">Evaluation Info</h3>
          <dl class="space-y-3 text-sm">
            <div>
              <dt class="text-muted-foreground text-xs uppercase tracking-wider mb-1">Ticket ID</dt>
              <dd class="font-medium">
                <router-link :to="`/tickets/${evaluation.ticket_id}`" class="text-primary hover:underline">
                  #{{ evaluation.ticket_id.split('-')[0] }}
                </router-link>
              </dd>
            </div>
            <div>
              <dt class="text-muted-foreground text-xs uppercase tracking-wider mb-1">Client</dt>
              <dd class="font-medium flex items-center gap-2">
                <img
                  v-if="evaluation.client?.avatar_url"
                  :src="evaluation.client.avatar_url"
                  :alt="evaluation.client.name"
                  class="w-5 h-5 shrink-0 rounded-full object-cover"
                  referrerpolicy="no-referrer"
                />
                <div
                  v-else
                  class="w-5 h-5 rounded-full bg-primary flex items-center justify-center text-primary-foreground text-[9px] font-semibold shrink-0"
                >
                  {{ getAvatarInitials(evaluation.client?.name, evaluation.client?.email) }}
                </div>
                {{ evaluation.client?.name || 'Unknown' }}
              </dd>
            </div>
            <div>
              <dt class="text-muted-foreground text-xs uppercase tracking-wider mb-1">Service</dt>
              <dd class="font-medium">{{ evaluation.ticket?.service?.name || 'N/A' }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground text-xs uppercase tracking-wider mb-1">Template</dt>
              <dd class="font-medium">{{ evaluation.template?.name || 'N/A' }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground text-xs uppercase tracking-wider mb-1">Submitted At</dt>
              <dd class="font-medium">{{ formatDate(evaluation.submitted_at) }}</dd>
            </div>
          </dl>
        </div>
      </div>

      <!-- Right Column: Questions & Answers -->
      <div class="md:col-span-2 space-y-4">
        <div class="panel p-0 overflow-hidden">
          <div class="p-5 border-b border-border bg-muted/10">
            <h3 class="text-lg font-semibold text-foreground">Responses</h3>
            <p class="text-sm text-muted-foreground mt-1">Here is what the client answered for each question.</p>
          </div>
          
          <div class="divide-y divide-border">
            <div 
              v-for="(question, index) in evaluation.template?.questions || []" 
              :key="question.id" 
              class="p-5 hover:bg-muted/10 transition-colors"
            >
              <h4 class="text-sm font-medium text-foreground mb-3 flex items-start gap-2">
                <span class="text-muted-foreground shrink-0">{{ index + 1 }}.</span>
                <span>{{ question.question_text }}</span>
              </h4>
              
              <div class="pl-6">
                <!-- Answer Display -->
                <div v-if="hasAnswer(question.id)">
                  <!-- 5 Star Rating -->
                  <div v-if="question.question_type === 'five_star'" class="flex items-center gap-1">
                    <Star 
                      v-for="n in 5" 
                      :key="n" 
                      :size="18" 
                      :class="n <= getAnswer(question.id) ? 'text-amber-500 fill-amber-500' : 'text-muted'" 
                    />
                    <span class="ml-2 text-sm font-medium">{{ getAnswer(question.id) }} / 5</span>
                  </div>
                  
                  <!-- Yes/No or Choice -->
                  <div v-else-if="['yes_no', 'multiple_choice'].includes(question.question_type)" class="inline-flex">
                    <span class="px-2.5 py-1 rounded-md bg-primary/10 text-primary text-sm font-medium border border-primary/20">
                      {{ getAnswer(question.id) }}
                    </span>
                  </div>

                  <!-- Likert Scale -->
                  <div v-else-if="question.question_type === 'likert'" class="inline-flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-md bg-primary/10 text-primary text-sm font-medium border border-primary/20">
                      {{ getLikertLabel(getAnswer(question.id)) }}
                    </span>
                    <span class="text-xs text-muted-foreground">{{ getAnswer(question.id) }} / 5</span>
                  </div>
                  
                  <!-- Multi Select -->
                  <div v-else-if="question.question_type === 'multi_select'" class="flex flex-wrap gap-2">
                    <span 
                      v-for="(val, vIdx) in parseMultiSelect(getAnswer(question.id))" 
                      :key="vIdx"
                      class="px-2.5 py-1 rounded-md bg-muted text-foreground text-sm border border-border"
                    >
                      {{ val }}
                    </span>
                  </div>
                  
                  <!-- Numeric -->
                  <div v-else-if="question.question_type === 'numeric'" class="text-xl font-bold text-primary tabular-nums">
                    {{ getAnswer(question.id) }}
                  </div>
                  
                  <!-- Open Text -->
                  <div v-else class="text-sm text-foreground bg-muted/30 p-3 rounded-md border border-border whitespace-pre-wrap">
                    {{ getAnswer(question.id) }}
                  </div>
                </div>
                <div v-else class="text-sm text-muted-foreground italic">
                  No answer provided.
                </div>
              </div>
            </div>
          </div>
          
          <div v-if="!evaluation.template?.questions?.length" class="p-8 text-center text-muted-foreground">
            No questions found in this template.
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from '@/composables/useI18n';
import { AlertCircle, Loader2, ArrowLeft, Star } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useEvaluationsStore } from '@/stores/evaluations';
import { getAvatarInitials } from '@/utils/format';

const route = useRoute();
const { t } = useI18n();
const store = useEvaluationsStore();
const evaluation = ref(null);

onMounted(async () => {
  const id = route.params.id;
  if (id) {
    evaluation.value = await store.fetchEvaluation(id);
  }
});

function hasAnswer(questionId) {
  const qid = Number(questionId);
  return evaluation.value?.responses?.some(r => Number(r.question_id) === qid);
}

function getAnswer(questionId) {
  const qid = Number(questionId);
  const resp = evaluation.value?.responses?.find(r => Number(r.question_id) === qid);
  return resp ? resp.answer_value : null;
}

const likertLabels = computed(() => [
  t('ticket.detail.evaluation.likert.stronglyDisagree'),
  t('ticket.detail.evaluation.likert.disagree'),
  t('ticket.detail.evaluation.likert.neutral'),
  t('ticket.detail.evaluation.likert.agree'),
  t('ticket.detail.evaluation.likert.stronglyAgree'),
]);

function getLikertLabel(value) {
  if (value === undefined || value === null || value === '') return '';
  const idx = Number(value) - 1;
  return likertLabels.value[idx] ?? String(value);
}

function parseMultiSelect(val) {
  if (!val) return [];
  try {
    const parsed = JSON.parse(val);
    return Array.isArray(parsed) ? parsed : [val];
  } catch (e) {
    return [val];
  }
}

function formatDate(dateString) {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString(undefined, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}
</script>
