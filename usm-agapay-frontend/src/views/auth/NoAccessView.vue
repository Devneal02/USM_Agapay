<template>
  <section class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-3">
    <h1 class="text-xl font-semibold">No pages available</h1>
    <p class="text-muted-foreground">This account has no accessible pages with its current permissions and enabled features. Contact a system administrator to review its access.</p>
    <p v-if="auth.isImpersonating" class="text-muted-foreground">Use Stop Impersonating above to return to your account.</p>
  </section>
</template>
<script setup>
import { useAuthStore } from '@/stores/auth';
const auth = useAuthStore();
</script>
