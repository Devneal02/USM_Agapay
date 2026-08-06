<template>
  <div class="not-found-page" style="text-align:center; padding: 4rem 2rem;">
    <h1 style="font-size: 4rem; font-weight: 800; color: var(--color-primary-800); margin: 0;">404</h1>
    <p style="color: #6b7280; margin-top: 0.5rem;">{{ t('notFound.message') }}</p>
    <RouterLink :to="auth.safeHome()" style="color: var(--color-primary-800); font-weight: 600; text-decoration: none;">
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
