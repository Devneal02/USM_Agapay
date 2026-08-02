<template>
  <div
    class="auth-decor pointer-events-none absolute inset-0 z-0 overflow-hidden"
    aria-hidden="true"
  >
    <!-- Faint editorial grid, faded toward the edges -->
    <div class="auth-decor-grid absolute inset-0" />

    <!-- Soft radial glow behind the headline -->
    <div class="auth-decor-glow absolute -top-48 left-1/2 h-[34rem] w-[80rem] max-w-none -translate-x-1/2 rounded-full" />

    <!-- Floating blurred accents -->
    <div class="auth-decor-blob auth-float-slow absolute -left-40 top-[20%] h-80 w-80 rounded-full bg-primary/[0.07] dark:bg-primary-400/10" />
    <div class="auth-decor-blob auth-float-slower absolute -right-40 bottom-[16%] h-96 w-96 rounded-full bg-accent-400/[0.13] dark:bg-accent-500/5" />

    <!-- Thin abstract lines -->
    <div class="absolute left-[10%] top-[34%] h-40 w-px rotate-12 bg-border/80 dark:bg-border" />
    <div class="absolute right-[12%] top-[24%] h-52 w-px -rotate-6 bg-border/80 dark:bg-border" />

    <!-- Minimal geometric marks -->
    <div class="absolute bottom-[26%] left-[16%] h-6 w-6 rounded-full border border-primary/25 dark:border-primary-400/20" />
    <div class="absolute right-[18%] top-[42%] h-2.5 w-2.5 rounded-full bg-primary/20 dark:bg-primary-400/25" />
    <div class="absolute right-[32%] top-[18%] h-8 w-8 rotate-45 border border-border/80 dark:border-border" />

    <!-- Additional editorial marks -->
    <div class="absolute left-[30%] top-[12%] h-20 w-20 rounded-full border border-border/50 dark:border-border" />
    <div class="absolute left-[42%] bottom-[24%] h-36 w-px -rotate-12 bg-border/70 dark:bg-border" />
    <div class="absolute left-[52%] top-[10%] h-1.5 w-1.5 rounded-full bg-primary/25 dark:bg-primary-400/30" />
    <div class="absolute left-[14%] top-[30%] h-2 w-2 rounded-full bg-accent-500/40 dark:bg-accent-500/20" />
    <div class="absolute right-[6%] top-[56%] h-5 w-5 rotate-45 border border-primary/25 dark:border-primary-400/20" />
    <div class="auth-decor-plus absolute right-[14%] bottom-[38%] h-4 w-4 text-primary/30 dark:text-primary-400/25" />

    <!-- Soft film-grain for texture -->
    <div class="grain absolute inset-0 opacity-70" />
  </div>
</template>

<script setup>
defineOptions({ name: 'BackgroundDecor' })
</script>

<style scoped>
.auth-decor {
  --decor-line: rgba(15, 23, 42, 0.04);
}
:global(.dark) .auth-decor {
  --decor-line: rgba(248, 250, 252, 0.055);
}

.auth-decor-grid {
  background-image:
    linear-gradient(to right, var(--decor-line) 1px, transparent 1px),
    linear-gradient(to bottom, var(--decor-line) 1px, transparent 1px);
  background-size: 72px 72px;
  mask-image: radial-gradient(ellipse 75% 60% at 50% 35%, black 35%, transparent 100%);
  -webkit-mask-image: radial-gradient(ellipse 75% 60% at 50% 35%, black 35%, transparent 100%);
}

.auth-decor-glow {
  background: radial-gradient(closest-side, rgba(27, 94, 32, 0.06), transparent 72%);
  filter: blur(28px);
}
:global(.dark) .auth-decor-glow {
  background: radial-gradient(closest-side, rgba(74, 222, 128, 0.08), transparent 72%);
}

.auth-decor-blob {
  filter: blur(56px);
}

.auth-decor-plus {
  position: relative;
}
.auth-decor-plus::before,
.auth-decor-plus::after {
  content: "";
  position: absolute;
  background: currentColor;
}
.auth-decor-plus::before {
  left: 50%;
  top: 0;
  width: 1px;
  height: 100%;
  transform: translateX(-50%);
}
.auth-decor-plus::after {
  top: 50%;
  left: 0;
  height: 1px;
  width: 100%;
  transform: translateY(-50%);
}

@keyframes auth-float-slow {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(12px, -16px, 0) scale(1.04); }
}
@keyframes auth-float-slower {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(-14px, 12px, 0) scale(1.05); }
}
@media (prefers-reduced-motion: reduce) {
  .auth-float-slow,
  .auth-float-slower {
    animation: none;
  }
}
.auth-float-slow {
  animation: auth-float-slow 14s ease-in-out infinite;
}
.auth-float-slower {
  animation: auth-float-slower 18s ease-in-out infinite;
}
</style>
