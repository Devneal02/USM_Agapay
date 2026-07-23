<script setup>
import { ref, computed } from 'vue'
import { User, Mail, Phone, GraduationCap, Bell, Shield, Camera, Check, Loader2 } from 'lucide-vue-next'
import AppPageHeader from '@/components/AppPageHeader.vue'
import { useI18n } from '@/composables/useI18n'

import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const { t } = useI18n()
const authStore = useAuthStore()
const ui = useUiStore()

const isSaving = ref(false)
const isSaved = ref(false)
const isUploadingAvatar = ref(false)
const isAvatarUploaded = ref(false)
const saveError = ref(null)

const formData = ref({
  name: authStore.user?.name || '',
  email: authStore.user?.email || '',
  phone: authStore.user?.phone || '',
  college_program: authStore.user?.college_program || ''
})

const iconComponents = { User, Mail, Phone, GraduationCap }

const fileInput = ref(null)

const triggerAvatarUpload = () => {
  fileInput.value?.click()
}

const handleAvatarChange = async () => {
  if (!fileInput.value?.files?.length) return
  isUploadingAvatar.value = true
  isAvatarUploaded.value = false
  try {
    await authStore.updateAvatar(fileInput.value.files[0])
    isAvatarUploaded.value = true
    ui.toastSuccess(t('profile.avatar.updated', 'Avatar updated successfully'))
    setTimeout(() => {
      isAvatarUploaded.value = false
    }, 2000)
  } catch (error) {
    console.error('Failed to upload avatar', error)
    ui.toastError(t('profile.avatar.failed', 'Failed to upload avatar'))
  } finally {
    isUploadingAvatar.value = false
  }
}

const handleSave = async () => {
  if (isSaving.value) return
  isSaving.value = true
  isSaved.value = false
  saveError.value = null
  try {
    await authStore.updateProfile({
      name: formData.value.name,
      phone: formData.value.phone,
      college_program: formData.value.college_program
    })
    isSaved.value = true
    ui.toastSuccess(t('profile.save.success', 'Profile updated successfully'))
    setTimeout(() => {
      isSaved.value = false
    }, 2000)
  } catch (error) {
    saveError.value = error.response?.data?.message || 'Failed to update profile'
    ui.toastError(saveError.value)
  } finally {
    isSaving.value = false
  }
}

const resetForm = () => {
  isSaved.value = false
}

const saveButtonLabel = computed(() => {
  if (isSaving.value) return t('profile.actions.saving')
  if (isSaved.value) return t('profile.actions.saved')
  return t('profile.actions.save')
})
</script>

<template>
  <div class="app-page space-y-6 motion-reduce:animate-none animate-slide-up">
    <AppPageHeader
      :kicker="t('profile.page.kicker')"
      :title="t('profile.page.title')"
      :subtitle="t('profile.page.subtitle')"
    />

    <section class="editorial-card p-5">
      <div class="flex items-center gap-4">
        <div class="relative">
          <div
            v-if="!authStore.user?.avatar_url"
            :class="[
              'w-16 h-16 rounded-full bg-primary flex items-center justify-center text-white font-semibold text-2xl',
              'transition-all duration-300 ease-out motion-reduce:transition-none',
              isUploadingAvatar ? 'opacity-60 scale-95 motion-reduce:scale-100' : 'opacity-100 scale-100',
              isAvatarUploaded ? 'ring-2 ring-primary ring-offset-2 ring-offset-card' : '',
            ]"
          >
            {{ authStore.user?.name ? authStore.user.name.charAt(0).toUpperCase() : 'U' }}
          </div>
          <img
            v-else
            :src="authStore.user.avatar_url"
            :alt="authStore.user.name"
            referrerpolicy="no-referrer"
            :class="[
              'w-16 h-16 rounded-full object-cover',
              'transition-all duration-300 ease-out motion-reduce:transition-none',
              isUploadingAvatar ? 'opacity-60 scale-95 motion-reduce:scale-100' : 'opacity-100 scale-100',
              isAvatarUploaded ? 'ring-2 ring-primary ring-offset-2 ring-offset-card' : '',
            ]"
          />
          <button
            v-can="'profile.edit'"
            class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-card border border-border flex items-center justify-center hover:bg-muted transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50"
            :aria-label="t('profile.changePhoto')"
            @click="triggerAvatarUpload"
          >
            <Camera v-if="!isUploadingAvatar" :size="12" class="text-muted-foreground" />
            <Loader2 v-else :size="12" class="text-muted-foreground animate-spin motion-reduce:animate-none" />
          </button>
          <input
            ref="fileInput"
            type="file"
            accept="image/*"
            class="sr-only"
            @change="handleAvatarChange"
          />
        </div>
        <div class="flex-1 min-w-0">
          <div class="text-lg font-semibold text-foreground">{{ authStore.user?.name || 'User' }}</div>
          <span class="inline-flex items-center gap-1 mt-1 text-[11px] uppercase tracking-[0.14em] bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300 rounded-full px-2 py-0.5 font-medium">
            <Shield :size="10" /> {{ t(`role.${authStore.user?.role || 'client'}`) }}
          </span>
        </div>
      </div>
      <Transition
        enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0 -translate-y-1"
      >
        <p
          v-if="isUploadingAvatar"
          class="text-xs text-muted-foreground mt-3 flex items-center gap-1.5"
          role="status"
          aria-live="polite"
        >
          <Loader2 :size="12" class="animate-spin motion-reduce:animate-none" />
          {{ t('profile.avatar.uploading') }}
        </p>
        <p
          v-else-if="isAvatarUploaded"
          class="text-xs text-emerald-700 dark:text-emerald-300 mt-3 flex items-center gap-1.5"
          role="status"
          aria-live="polite"
        >
          <Check :size="12" />
          {{ t('profile.avatar.updated') }}
        </p>
      </Transition>
    </section>

    <section class="editorial-card overflow-hidden">
      <header class="px-5 py-4 border-b border-border">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('profile.personal.kicker') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('profile.personal.title') }}</h2>
      </header>
      <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <User :size="14" /> {{ t('profile.fields.fullName') }}
          </label>
          <input v-model="formData.name" class="input" />
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <Mail :size="14" /> {{ t('profile.fields.email') }}
          </label>
          <input v-model="formData.email" class="input opacity-60 bg-muted cursor-not-allowed" disabled />
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <Phone :size="14" /> {{ t('profile.fields.phone') }}
          </label>
          <input v-model="formData.phone" class="input" />
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <GraduationCap :size="14" /> {{ t('profile.fields.collegeProgram') }}
          </label>
          <input v-model="formData.college_program" class="input" />
        </div>
      </div>
      
      <div v-if="saveError" class="px-5 pb-4 text-sm text-red-500">
        {{ saveError }}
      </div>
    </section>


    <div v-can="'profile.edit'" class="flex items-center justify-end gap-3 pt-2">
      <button
        type="button"
        class="btn btn-ghost"
        :disabled="isSaving"
        @click="resetForm"
      >
        {{ t('common.cancel') }}
      </button>
      <button
        type="button"
        class="btn btn-primary shadow-sm disabled:opacity-70"
        :disabled="isSaving"
        :class="isSaved ? 'motion-reduce:animate-none animate-scale-in' : ''"
        @click="handleSave"
      >
        <template v-if="isSaving">
          <Loader2 :size="14" class="animate-spin motion-reduce:animate-none" aria-hidden="true" />
          {{ saveButtonLabel }}
        </template>
        <template v-else-if="isSaved">
          <Check :size="14" aria-hidden="true" />
          {{ saveButtonLabel }}
        </template>
        <template v-else>
          {{ saveButtonLabel }}
        </template>
      </button>
    </div>
  </div>
</template>
