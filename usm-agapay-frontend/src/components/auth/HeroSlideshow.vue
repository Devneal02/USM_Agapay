<template>
  <div
    ref="slideshowRef"
    class="hidden lg:block relative w-[60%] h-screen overflow-hidden bg-foreground group"
    @mouseenter="pause"
    @mouseleave="resume"
    @keydown="handleKeydown"
    tabindex="0"
    role="region"
    :aria-label="t('login.slideshowLabel')"
    :aria-roledescription="t('login.slideshowRole')"
  >
    <div class="relative w-full h-full">
      <Slide
        v-for="(slide, index) in slides"
        :key="index"
        :slide="slide"
        :active="current === index"
      />
    </div>

    <SlideNavigation
      :visible="current !== null"
      @prev="prev"
      @next="next"
    />

    <SlideIndicators
      :total="slides.length"
      :current="current"
      @go="goTo"
    />

    <!-- Pause indicator -->
    <div
      v-if="isPaused"
      class="absolute top-6 left-6 z-20 flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/40 backdrop-blur-sm text-white/70 text-xs"
    >
      <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
      <span>{{ t('login.paused') }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useI18n } from '@/composables/useI18n'
import Slide from './Slide.vue'
import SlideNavigation from './SlideNavigation.vue'
import SlideIndicators from './SlideIndicators.vue'

const { t } = useI18n()

const slides = [
  {
    image: '/images/admin.png',
    kicker: t('login.slides.0.kicker'),
    heading: t('login.slides.0.heading'),
    description: t('login.slides.0.description')
  },
  {
    image: '/images/Green-Spaces-9.png',
    kicker: t('login.slides.1.kicker'),
    heading: t('login.slides.1.heading'),
    description: t('login.slides.1.description')
  },
  {
    image: '/images/lib.png',
    kicker: t('login.slides.2.kicker'),
    heading: t('login.slides.2.heading'),
    description: t('login.slides.2.description')
  },
  {
    image: '/images/mosq.png',
    kicker: t('login.slides.3.kicker'),
    heading: t('login.slides.3.heading'),
    description: t('login.slides.3.description')
  }
]

const current = ref(0)
const isPaused = ref(false)
const slideshowRef = ref(null)

let timer = null

function startTimer() {
  stopTimer()
  timer = setInterval(() => {
    current.value = (current.value + 1) % slides.length
  }, 5000)
}

function stopTimer() {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

function pause() {
  isPaused.value = true
  stopTimer()
}

function resume() {
  isPaused.value = false
  startTimer()
}

function prev() {
  current.value = (current.value - 1 + slides.length) % slides.length
}

function next() {
  current.value = (current.value + 1) % slides.length
}

function goTo(index) {
  current.value = index
}

function handleKeydown(e) {
  if (e.key === 'ArrowLeft') {
    e.preventDefault()
    prev()
  } else if (e.key === 'ArrowRight') {
    e.preventDefault()
    next()
  }
}

// Touch swipe support
let touchStartX = 0
let touchEndX = 0

function handleTouchStart(e) {
  touchStartX = e.changedTouches[0].screenX
}

function handleTouchEnd(e) {
  touchEndX = e.changedTouches[0].screenX
  const diff = touchStartX - touchEndX
  if (Math.abs(diff) > 50) {
    if (diff > 0) next()
    else prev()
  }
}

onMounted(() => {
  startTimer()
  slides.forEach(slide => {
    const img = new Image()
    img.src = slide.image
  })
  const el = slideshowRef.value
  if (el) {
    el.addEventListener('touchstart', handleTouchStart, { passive: true })
    el.addEventListener('touchend', handleTouchEnd, { passive: true })
  }
})

onUnmounted(() => {
  stopTimer()
  const el = slideshowRef.value
  if (el) {
    el.removeEventListener('touchstart', handleTouchStart)
    el.removeEventListener('touchend', handleTouchEnd)
  }
})
</script>
