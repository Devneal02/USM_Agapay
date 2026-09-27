<template>
  <section class="mb-5" aria-label="Office assignment">
    <div v-if="!office" class="warning-strip" role="status">
      You are not assigned to any office. Contact a system administrator to assign your office before using this page's functions.
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const office = computed(() => auth.user?.offices?.[0] ?? null);
</script>
