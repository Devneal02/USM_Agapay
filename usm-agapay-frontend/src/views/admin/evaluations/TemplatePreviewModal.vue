<template>
  <div class="modal-backdrop" role="dialog" aria-modal="true" @click.self="$emit('close')">
    <div class="bg-card w-full max-w-3xl max-h-[90vh] flex flex-col rounded-xl shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-border flex items-center justify-between sticky top-0 bg-card z-10">
        <div>
          <h2 class="text-xl font-bold text-foreground">Template Preview</h2>
          <p class="text-sm text-muted-foreground">{{ template.name || 'Untitled Template' }}</p>
        </div>
        <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" @click="$emit('close')">
          <X :size="20" aria-hidden="true" />
        </button>
      </div>
      
      <!-- Body -->
      <div class="flex-1 overflow-y-auto p-6 bg-muted/20">
        <div class="max-w-2xl mx-auto bg-card rounded-xl border border-border shadow-sm overflow-hidden">
          <div class="p-6 border-b border-border bg-primary/5">
            <h1 class="text-2xl font-bold text-foreground">{{ template.name || 'Untitled Evaluation' }}</h1>
            <p v-if="template.description" class="mt-2 text-sm text-muted-foreground">{{ template.description }}</p>
          </div>
          
          <div class="p-6 space-y-8">
            <div v-if="!template.questions || template.questions.length === 0" class="text-center py-8 text-muted-foreground">
              No questions added yet.
            </div>

            <div v-for="(q, index) in template.questions" :key="q.id || index" class="space-y-3">
              <label class="block text-sm font-medium text-foreground">
                <span class="mr-1">{{ index + 1 }}.</span>
                {{ q.question_text || 'Untitled Question' }}
                <span v-if="q.required" class="text-red-500 ml-1" title="Required">*</span>
              </label>

              <!-- Five Star -->
              <div v-if="q.question_type === 'five_star'" class="flex gap-2">
                <button
                  v-for="n in 5"
                  :key="n"
                  type="button"
                  class="p-2 rounded-full hover:bg-yellow-50 dark:hover:bg-yellow-500/10 text-muted-foreground hover:text-yellow-500 transition-colors"
                >
                  <Star :size="28" />
                </button>
              </div>

              <!-- Likert -->
              <div v-else-if="q.question_type === 'likert'" class="bg-muted/30 rounded-lg p-4 overflow-x-auto">
                <div class="flex justify-between min-w-[300px]">
                  <label v-for="(l, lIdx) in ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree']" :key="lIdx" class="flex flex-col items-center gap-2 cursor-pointer group">
                    <input type="radio" :name="`preview_q_${index}`" class="w-5 h-5 text-primary border-border focus:ring-primary" />
                    <span class="text-xs text-muted-foreground text-center group-hover:text-foreground w-16">{{ l }}</span>
                  </label>
                </div>
              </div>

              <!-- Numeric -->
              <div v-else-if="q.question_type === 'numeric'" class="flex flex-wrap gap-2">
                <label v-for="n in 10" :key="n" class="cursor-pointer">
                  <input type="radio" :name="`preview_q_${index}`" class="sr-only peer" />
                  <div class="w-10 h-10 flex items-center justify-center rounded-md border border-border bg-card text-foreground peer-checked:border-primary peer-checked:bg-primary/10 hover:border-primary/50 transition-colors">
                    {{ n }}
                  </div>
                </label>
              </div>

              <!-- Yes/No -->
              <div v-else-if="q.question_type === 'yes_no'" class="flex flex-col sm:flex-row gap-3">
                <label class="cursor-pointer flex-1 sm:flex-none">
                  <input type="radio" :name="`preview_q_${index}`" value="yes" class="sr-only peer" />
                  <div class="px-6 py-3 border border-border rounded-lg text-center font-medium text-foreground peer-checked:border-primary peer-checked:bg-primary/10 hover:border-primary/50 transition-colors">
                    Yes
                  </div>
                </label>
                <label class="cursor-pointer flex-1 sm:flex-none">
                  <input type="radio" :name="`preview_q_${index}`" value="no" class="sr-only peer" />
                  <div class="px-6 py-3 border border-border rounded-lg text-center font-medium text-foreground peer-checked:border-red-500 peer-checked:bg-red-50 hover:border-red-500/50 transition-colors">
                    No
                  </div>
                </label>
              </div>

              <!-- Multiple Choice -->
              <div v-else-if="q.question_type === 'multiple_choice'" class="space-y-2">
                <label v-for="(opt, oIdx) in q.options" :key="oIdx" class="flex items-center gap-3 p-3 border border-border rounded-lg cursor-pointer hover:bg-muted/50 transition-colors">
                  <input type="radio" :name="`preview_q_${index}`" class="w-4 h-4 text-primary border-border focus:ring-primary" />
                  <span class="text-sm text-foreground">{{ opt || `Option ${oIdx + 1}` }}</span>
                </label>
              </div>

              <!-- Multi-Select -->
              <div v-else-if="q.question_type === 'multi_select'" class="space-y-2">
                <label v-for="(opt, oIdx) in q.options" :key="oIdx" class="flex items-center gap-3 p-3 border border-border rounded-lg cursor-pointer hover:bg-muted/50 transition-colors">
                  <input type="checkbox" class="w-4 h-4 rounded text-primary border-border focus:ring-primary" />
                  <span class="text-sm text-foreground">{{ opt || `Option ${oIdx + 1}` }}</span>
                </label>
              </div>

              <!-- Open Text -->
              <div v-else-if="q.question_type === 'open_text'">
                <textarea rows="3" class="w-full border border-border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary bg-card" placeholder="Your answer..."></textarea>
              </div>
            </div>
          </div>
          <div class="p-6 border-t border-border bg-muted/10 flex justify-end">
             <button type="button" class="btn btn-primary opacity-70 cursor-not-allowed">Submit Evaluation</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { X, Star } from 'lucide-vue-next';

defineProps({
  template: {
    type: Object,
    required: true
  }
});
defineEmits(['close']);
</script>
