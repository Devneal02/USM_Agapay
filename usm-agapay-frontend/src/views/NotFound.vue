<template>
  <div class="not-found-page flex flex-col items-center justify-center text-center px-4 py-12 sm:py-20">
    <h1 class="text-5xl sm:text-7xl font-extrabold text-primary tracking-tight">404</h1>
    <p class="text-sm sm:text-base text-muted-foreground mt-2 max-w-md">{{ t('notFound.message') }}</p>
    <RouterLink :to="auth.safeHome()" class="btn btn-primary mt-6 text-xs sm:text-sm px-4 py-2">
      ← {{ t('notFound.backHome') }}
    </RouterLink>
  </div>
</template>
<script setup>
import { RouterLink } from 'vue-router';
import { useI18n } from '@/composables/useI18n';
import { useAuthStore } from '@/stores/auth';

const { t } = useI18n();
const auth = useAuthStore();
</script>
