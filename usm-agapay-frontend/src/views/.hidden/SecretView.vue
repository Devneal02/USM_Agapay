<template>
  <div class="flex min-h-screen w-full flex-col items-center justify-center bg-background px-4 font-sans gap-6">
    <img :src="secretImage" alt="Secret Image" class="w-16 md:w-20 h-auto rounded-lg shadow-lg opacity-80" />
    <p class="text-foreground text-base font-medium tracking-wide md:text-lg text-center">
      <span class="text-primary text-lg md:text-xl font-bold">Lmb_sws</span> was here.
    </p>
  </div>
</template>

<script setup>
import secretImage from '@/assets/.hidden/lmb.jpg'
// Hidden easter-egg page. Reached only by typing the URL — no navigation
// entry anywhere. Rendered with layout "none" so no sidebar/navbar shell.
</script>
