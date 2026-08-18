<template>
  <div class="flex min-h-screen w-full flex-col items-center justify-center overflow-x-auto overflow-y-auto bg-background px-4 py-8 font-sans gap-6">
    <img :src="zefrImage" alt="Zefr Image" class="w-[15%] h-auto rounded-lg shadow-lg opacity-80" />
    <p class="text-foreground text-xl font-medium tracking-wide md:text-3xl text-center">
      Zefr{w4s_h3r3_1n_U5M}
    </p>
  </div>
</template>

<script setup>
import zefrImage from '@/assets/.hidden/zefr.jpg'
</script>