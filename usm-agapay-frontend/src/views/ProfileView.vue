<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { User, Mail, Phone, GraduationCap, Shield, Camera, Check, Loader2, Building2, Calendar, AlertCircle, Save } from 'lucide-vue-next'
import AppPageHeader from '@/components/AppPageHeader.vue'
import { useI18n } from '@/composables/useI18n'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const { t } = useI18n()
const authStore = useAuthStore()
const ui = useUiStore()

import { useLegalStore } from '@/stores/legal'
import { formatDate, roleLabel as getRoleLabel } from '@/utils/format'

const legalStore = useLegalStore()
const consentStatus = ref(null)
const consentLoading = ref(false)

function consentDocLabel(type) {
  const map = { terms: 'Terms & Conditions', privacy: 'Privacy Policy', cookies: 'Cookie Policy' }
  return map[type] || type
}

onMounted(async () => {
  consentLoading.value = true
  try {
    const result = await legalStore.fetchConsentStatus()
    consentStatus.value = result
  } catch {
    consentStatus.value = null
  } finally {
    consentLoading.value = false
  }
})

const isSaving = ref(false)
const isSaved = ref(false)
const isUploadingAvatar = ref(false)
const isAvatarUploaded = ref(false)
const pendingAvatar = ref(null)
const avatarPreviewUrl = ref(null)
const saveError = ref(null)

const formData = ref({
  name: authStore.user?.name || '',
  phone: authStore.user?.phone || '',
  college_program: authStore.user?.college_program || ''
})

const originalData = ref({ ...formData.value })

const isDirty = computed(() => {
  return formData.value.name !== originalData.value.name ||
    formData.value.phone !== originalData.value.phone ||
    formData.value.college_program !== originalData.value.college_program
})

const nameError = computed(() => {
  const v = formData.value.name.trim()
  if (!v) return 'Name is required.'
  if (v.length > 255) return 'Name is too long.'
  return null
})

const phoneError = computed(() => {
  const v = formData.value.phone.trim()
  if (!v) return null
  if (!/^[0-9+\s().-]+$/.test(v)) return 'Phone may only contain numbers, spaces, and + - ( ).'
  if (v.length > 50) return 'Phone is too long.'
  return null
})

const displayAvatarUrl = computed(() => {
  if (avatarPreviewUrl.value) return avatarPreviewUrl.value
  return authStore.user?.avatar_url || null
})

const canSave = computed(() => !nameError.value && !phoneError.value && (isDirty.value || pendingAvatar.value))

const fileInput = ref(null)

const triggerAvatarUpload = () => {
  fileInput.value?.click()
}

const clearPendingAvatar = () => {
  pendingAvatar.value = null
  if (avatarPreviewUrl.value) {
    URL.revokeObjectURL(avatarPreviewUrl.value)
    avatarPreviewUrl.value = null
  }
}

const handleAvatarChange = () => {
  const file = fileInput.value?.files?.[0]
  fileInput.value.value = ''
  if (!file) return

  if (!file.type.startsWith('image/')) {
    ui.toastError(t('profile.avatar.invalidType', 'Only image files are allowed.'))
    return
  }
  if (file.size > 5 * 1024 * 1024) {
    ui.toastError(t('profile.avatar.tooLarge', 'Image must be 5 MB or smaller.'))
    return
  }

  if (avatarPreviewUrl.value) URL.revokeObjectURL(avatarPreviewUrl.value)
  pendingAvatar.value = file
  avatarPreviewUrl.value = URL.createObjectURL(file)
  isAvatarUploaded.value = false
}

onUnmounted(clearPendingAvatar)

const handleSave = async () => {
  if (!canSave.value || isSaving.value) return
  isSaving.value = true
  isSaved.value = false
  isAvatarUploaded.value = false
  saveError.value = null
  try {
    await authStore.updateProfile({
      name: formData.value.name.trim(),
      phone: formData.value.phone.trim() || null,
      college_program: formData.value.college_program.trim() || null
    })
    if (pendingAvatar.value) {
      isUploadingAvatar.value = true
      try {
        await authStore.updateAvatar(pendingAvatar.value)
        isAvatarUploaded.value = true
      } finally {
        isUploadingAvatar.value = false
      }
      clearPendingAvatar()
    }
    originalData.value = { ...formData.value }
    isSaved.value = true
    ui.toastSuccess(t('profile.save.success', 'Profile updated successfully'))
    setTimeout(() => { isSaved.value = false }, 2000)
  } catch (error) {
    saveError.value = error.response?.data?.message || 'Failed to update profile'
    ui.toastError(t('profile.avatar.failed', saveError.value))
  } finally {
    isSaving.value = false
  }
}

const resetForm = () => {
  formData.value = { ...originalData.value }
  clearPendingAvatar()
  isAvatarUploaded.value = false
  saveError.value = null
  isSaved.value = false
}

const saveButtonLabel = computed(() => {
  if (isSaving.value) return t('profile.actions.saving', 'Saving...')
  if (isSaved.value) return t('profile.actions.saved', 'Saved!')
  return t('profile.actions.save', 'Save Changes')
})

const roleLabel = computed(() => {
  return getRoleLabel(authStore.user?.role)
})

const statusLabel = computed(() => {
  const map = { active: 'Active', warning: 'Warning', suspended: 'Suspended', disabled: 'Disabled' }
  return map[authStore.user?.status] || authStore.user?.status
})

const statusClass = computed(() => {
  const map = {
    active: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
    warning: 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
    suspended: 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-300',
    disabled: 'bg-gray-100 text-gray-500 dark:bg-gray-500/10 dark:text-gray-400',
  }
  return map[authStore.user?.status] || ''
})

const memberSince = computed(() => {
  if (!authStore.user?.created_at) return null
  return new Date(authStore.user.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })
})

const officeNames = computed(() => {
  const offices = authStore.user?.offices
  if (!offices || !offices.length) return null
  return offices.map(o => o.name).join(', ')
})
</script>

<template>
  <div class="app-page space-y-6 motion-reduce:animate-none animate-slide-up">
    <AppPageHeader
      :kicker="t('profile.page.kicker', 'Account')"
      :title="t('profile.page.title', 'My Profile')"
      :subtitle="t('profile.page.subtitle', 'Manage your personal information and account details.')"
    />

    <!-- Avatar + Identity -->
    <section class="editorial-card p-5">
      <div class="flex items-center gap-4">
        <div class="relative">
          <div
            v-if="!displayAvatarUrl"
            :class="[
              'w-16 h-16 rounded-full bg-primary flex items-center justify-center text-white font-semibold text-2xl',
              'transition-all duration-300 ease-out motion-reduce:transition-none',
              isUploadingAvatar ? 'opacity-60 scale-95 motion-reduce:scale-100' : 'opacity-100 scale-100',
              pendingAvatar || isAvatarUploaded ? 'ring-2 ring-primary ring-offset-2 ring-offset-card' : '',
            ]"
          >
            {{ authStore.user?.name ? authStore.user.name.charAt(0).toUpperCase() : 'U' }}
          </div>
          <img
            v-else
            :src="displayAvatarUrl"
            :alt="authStore.user.name"
            referrerpolicy="no-referrer"
            :class="[
              'w-16 h-16 rounded-full object-cover',
              'transition-all duration-300 ease-out motion-reduce:transition-none',
              isUploadingAvatar ? 'opacity-60 scale-95 motion-reduce:scale-100' : 'opacity-100 scale-100',
              pendingAvatar || isAvatarUploaded ? 'ring-2 ring-primary ring-offset-2 ring-offset-card' : '',
            ]"
          />
          <button
            v-can="'profile.edit'"
            class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-card border border-border flex items-center justify-center hover:bg-muted transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50"
            :aria-label="t('profile.changePhoto', 'Change photo')"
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
        <p v-if="isUploadingAvatar" class="text-xs text-muted-foreground mt-3 flex items-center gap-1.5" role="status" aria-live="polite">
          <Loader2 :size="12" class="animate-spin motion-reduce:animate-none" />
          {{ t('profile.avatar.uploading', 'Uploading...') }}
        </p>
        <p v-else-if="pendingAvatar" class="text-xs text-amber-700 dark:text-amber-300 mt-3 flex items-center gap-1.5" role="status" aria-live="polite">
          <AlertCircle :size="12" />
          {{ t('profile.avatar.staged', 'New photo selected — it will be saved when you press Save Changes.') }}
        </p>
        <p v-else-if="isAvatarUploaded" class="text-xs text-emerald-700 dark:text-emerald-300 mt-3 flex items-center gap-1.5" role="status" aria-live="polite">
          <Check :size="12" />
          {{ t('profile.avatar.updated', 'Avatar updated') }}
        </p>
      </Transition>
    </section>

    <!-- Account Details (read-only) -->
    <section class="editorial-card overflow-hidden">
      <header class="px-5 py-4 border-b border-border">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('profile.account.kicker', 'Account') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('profile.account.title', 'Account Details') }}</h2>
      </header>
      <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
          <Mail :size="16" class="text-muted-foreground shrink-0" />
          <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Email</p>
            <p class="text-sm text-foreground truncate">{{ authStore.user?.email }}</p>
          </div>
        </div>
        <div class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
          <Shield :size="16" class="text-muted-foreground shrink-0" />
          <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Role</p>
            <p class="text-sm text-foreground">{{ roleLabel }}</p>
          </div>
        </div>
        <div v-if="officeNames" class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
          <Building2 :size="16" class="text-muted-foreground shrink-0" />
          <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Office</p>
            <p class="text-sm text-foreground truncate">{{ officeNames }}</p>
          </div>
        </div>
        <div v-if="memberSince" class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
          <Calendar :size="16" class="text-muted-foreground shrink-0" />
          <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Member Since</p>
            <p class="text-sm text-foreground">{{ memberSince }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Personal Information (editable) -->
    <section class="editorial-card overflow-hidden">
      <header class="px-5 py-4 border-b border-border">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('profile.personal.kicker', 'Personal Information') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('profile.personal.title', 'Personal Details') }}</h2>
      </header>
      <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <User :size="14" /> {{ t('profile.fields.fullName', 'Full Name') }} <span class="text-red-500">*</span>
          </label>
          <input v-model="formData.name" class="input" :class="nameError ? 'border-red-500 focus:ring-red-500/50' : ''" maxlength="255" />
          <p v-if="nameError" class="text-xs text-red-500 mt-1 flex items-center gap-1">
            <AlertCircle :size="12" /> {{ nameError }}
          </p>
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <Mail :size="14" /> {{ t('profile.fields.email', 'Email') }}
          </label>
          <input :value="authStore.user?.email" class="input opacity-60 bg-muted cursor-not-allowed" disabled />
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <Phone :size="14" /> {{ t('profile.fields.phone', 'Phone') }}
          </label>
          <input v-model="formData.phone" class="input" :class="phoneError ? 'border-red-500 focus:ring-red-500/50' : ''" maxlength="50" inputmode="tel" placeholder="Optional" />
          <p v-if="phoneError" class="text-xs text-red-500 mt-1 flex items-center gap-1">
            <AlertCircle :size="12" /> {{ phoneError }}
          </p>
        </div>
        <div>
          <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground flex items-center gap-1.5 mb-1 font-medium">
            <GraduationCap :size="14" /> {{ t('profile.fields.collegeProgram', 'College / Program') }}
          </label>
          <input v-model="formData.college_program" class="input" maxlength="255" placeholder="Optional" />
        </div>
      </div>

      <div v-if="saveError" class="px-5 pb-4 text-sm text-red-500 flex items-center gap-1.5">
        <AlertCircle :size="14" /> {{ saveError }}
      </div>
    </section>

    <!-- Legal & Consent -->
    <section class="editorial-card overflow-hidden">
      <header class="px-5 py-4 border-b border-border">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Legal &amp; Consent</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">Accepted Legal Documents</h2>
      </header>
      <div class="p-5 space-y-4">
        <div v-if="consentLoading" class="flex items-center gap-2 text-sm text-muted-foreground">
          <Loader2 :size="14" class="animate-spin motion-reduce:animate-none" />
          Loading consent status...
        </div>
        <div v-else-if="consentStatus && consentStatus.accepted_documents?.length" class="space-y-3">
          <div
            v-for="doc in consentStatus.accepted_documents"
            :key="`consent-${doc.document_type}-${doc.version}`"
            class="flex items-center justify-between p-3 rounded-lg bg-muted/50"
          >
            <div class="min-w-0 flex-1">
              <p class="font-medium text-foreground">{{ consentDocLabel(doc.document_type) }}</p>
              <p class="text-xs text-muted-foreground mt-0.5">
                Version {{ doc.version }} &middot; Accepted {{ formatDate(doc.accepted_at) }}
              </p>
            </div>
            <span class="inline-flex items-center gap-1 text-[11px] uppercase tracking-[0.14em] bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 rounded-full px-2 py-0.5 font-medium">
              <Check :size="10" /> Accepted
            </span>
          </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
          No consent records found.
        </p>

        <div class="flex items-center gap-4 pt-2">
          <a href="/terms" target="_blank" rel="noopener noreferrer" class="text-sm text-primary hover:underline">
            View Current Terms
          </a>
          <a href="/privacy" target="_blank" rel="noopener noreferrer" class="text-sm text-primary hover:underline">
            View Current Privacy Policy
          </a>
        </div>
      </div>
    </section>

    <!-- Actions -->
    <div v-can="'profile.edit'" class="flex items-center justify-end gap-3 pt-2">
      <Transition
        enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <span v-if="(isDirty || pendingAvatar) && !isSaved" class="text-xs text-muted-foreground mr-auto flex items-center gap-1.5">
          <AlertCircle :size="12" /> Unsaved changes
        </span>
      </Transition>
      <button
        type="button"
        class="btn btn-ghost"
        :disabled="isSaving || (!isDirty && !pendingAvatar)"
        @click="resetForm"
      >
        {{ t('common.cancel', 'Cancel') }}
      </button>
      <button
        type="button"
        class="btn btn-primary shadow-sm disabled:opacity-70"
        :disabled="isSaving || !canSave"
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
          <Save :size="14" aria-hidden="true" />
          {{ saveButtonLabel }}
        </template>
      </button>
    </div>
  </div>
</template>
