<template>
  <div class="app-page">
    <AppPageHeader
      :title="t('ticket.create.title')"
      :subtitle="t('ticket.create.subtitle')"
    >
    </AppPageHeader>

    <div
      v-if="
        isChecking ||
        (services.availableLoading && !services.availableItems.length)
      "
      class="flex flex-col items-center justify-center min-h-[40vh] gap-4"
    >
      <Loader2
        :size="40"
        class="animate-spin text-primary/60"
        aria-hidden="true"
      />
      <p class="text-sm font-medium text-muted-foreground animate-pulse">
        {{ t("ticket.create.fields.loadingServices") }}
      </p>
    </div>

    <template v-else>
      <div v-if="!canCreateCheck.allowed" class="mx-auto mt-4 max-w-2xl">
        <EmptyState
          :title="t('ticket.create.notAllowed')"
          :description="canCreateCheck.reason"
        >
          <template #icon
            ><AlertCircle :size="32" class="text-red-500" aria-hidden="true"
          /></template>
          <template #actions>
            <RouterLink to="/tickets" class="btn btn-primary mt-4">{{
              t("ticket.create.goToMyTickets")
            }}</RouterLink>
          </template>
        </EmptyState>
      </div>

      <form
        v-else
        class="mt-1.5 sm:mt-2.5 w-full flex flex-col bg-card border border-border rounded-xl shadow-sm"
        @submit.prevent="submit"
        @paste="handlePaste"
      >
        <!-- Top Alert -->
        <div
          v-if="spamWarning"
          class="flex items-start gap-2 border-b border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200"
          role="status"
        >
          <AlertTriangle
            :size="16"
            class="mt-0.5 shrink-0"
            aria-hidden="true"
          />
          <span>
            {{ t("ticket.create.spamWarning", { score: spamWarning }) }}
          </span>
        </div>

        <!-- Horizontal Stepper -->
        <div class="px-3 sm:px-6 py-2.5 sm:py-3.5 border-b bg-transparent">
          <div class="relative max-w-2xl mx-auto">
            <!-- Continuous Connecting Line (runs from center of Step 1 to center of Step 3 with no gaps) -->
            <div
              class="absolute top-3.5 sm:top-4 left-[16.666%] right-[16.666%] -translate-y-1/2 h-1 bg-muted rounded-full overflow-hidden pointer-events-none"
              aria-hidden="true"
            >
              <div
                class="h-full bg-primary transition-all duration-300"
                :style="{
                  width:
                    currentStep === 1
                      ? '0%'
                      : currentStep === 2
                        ? '50%'
                        : '100%',
                }"
              />
            </div>

            <!-- Step Items Grid -->
            <div class="grid grid-cols-3 relative z-10">
              <div
                v-for="step in steps"
                :key="step.id"
                class="flex flex-col items-center gap-1 sm:gap-2 transition-opacity"
                :class="
                  currentStep > step.id ? 'cursor-pointer hover:opacity-80' : ''
                "
                :role="currentStep > step.id ? 'button' : undefined"
                :tabindex="currentStep > step.id ? 0 : undefined"
                @click="goToStep(step.id)"
                @keydown.enter="goToStep(step.id)"
                @keydown.space.prevent="goToStep(step.id)"
              >
                <div
                  class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs sm:text-sm font-semibold transition-all duration-300 ring-4 ring-card"
                  :class="
                    currentStep > step.id
                      ? 'bg-primary text-primary-foreground'
                      : currentStep === step.id
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-card border-2 border-border text-muted-foreground'
                  "
                >
                  <Check
                    v-if="currentStep > step.id"
                    :size="13"
                    class="sm:size-4"
                    stroke-width="3"
                  />
                  <span v-else>{{ step.id }}</span>
                </div>
                <span
                  class="text-[10px] sm:text-xs font-medium text-center leading-tight px-0.5"
                  :class="
                    currentStep === step.id
                      ? 'text-foreground font-semibold'
                      : currentStep > step.id
                        ? 'text-foreground'
                        : 'text-muted-foreground'
                  "
                >
                  {{ step.label }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Main Content Area -->
        <div class="p-3.5 sm:p-5 md:p-6 flex-1 min-h-[300px] sm:min-h-[360px]">
          <!-- Step 1: Select Service -->
          <div
            v-if="currentStep === 1"
            class="space-y-3.5 sm:space-y-5 animate-in fade-in slide-in-from-bottom-2 duration-300"
          >
            <div>
              <h2 class="text-base sm:text-lg font-semibold mb-0.5">
                {{ t("ticket.create.sections.service") }}
              </h2>
              <p class="text-sm text-muted-foreground">
                Select the office and service for your request.
              </p>
            </div>

            <!-- Loading Skeleton while fetching services and offices -->
            <div
              v-if="services.loading && !services.availableItems.length"
              class="space-y-4"
              role="status"
              aria-label="Loading services and offices"
            >
              <div class="max-w-md space-y-1.5">
                <div class="h-4 w-28 rounded bg-muted animate-pulse" />
                <div class="h-9 sm:h-9.5 w-full rounded-lg bg-muted animate-pulse" />
              </div>
              <div class="max-w-md space-y-1.5">
                <div class="h-4 w-24 rounded bg-muted animate-pulse" />
                <div class="h-9 sm:h-9.5 w-full rounded-lg bg-muted animate-pulse" />
              </div>
              <div class="grid gap-3 sm:grid-cols-2">
                <div
                  v-for="i in 4"
                  :key="i"
                  class="h-24 rounded-xl border border-border bg-card/60 p-4 animate-pulse space-y-2"
                >
                  <div class="h-4 w-1/2 rounded bg-muted" />
                  <div class="h-3 w-3/4 rounded bg-muted/70" />
                  <div class="h-3 w-1/3 rounded bg-muted/50" />
                </div>
              </div>
            </div>

            <!-- Empty State if no services exist -->
            <EmptyState
              v-else-if="!services.availableItems.length"
              :title="t('ticket.create.fields.noServicesAvailable', 'No Services Available')"
              :description="t('ticket.create.fields.noServicesAvailableDesc', 'There are no active services available for requests at this time. Please contact your office administrator.')"
            >
              <template #icon><Building2 :size="24" /></template>
            </EmptyState>

            <div
              v-else
              class="space-y-3 sm:space-y-4"
            >
              <!-- Office filter dropdown -->
              <div v-if="availableOffices.length > 0" class="max-w-md">
                <label
                  for="office-filter"
                  class="mb-1 block text-xs sm:text-sm font-medium text-foreground"
                >
                  {{ t("ticket.create.fields.office") }}
                </label>
                <div class="relative">
                  <Building2
                    :size="16"
                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                  />
                  <select
                    id="office-filter"
                    v-model="selectedOffice"
                    class="select pl-8.5 sm:pl-9 text-xs sm:text-sm h-9 sm:h-9.5 w-full"
                    @change="serviceSearch = ''"
                  >
                    <option :value="null">
                      {{
                        t("ticket.create.fields.allOffices", {
                          count: availableOffices.length,
                        })
                      }}
                    </option>
                    <option
                      v-for="office in availableOffices"
                      :key="office.id ?? office.name"
                      :value="office.name"
                    >
                      {{ office.name }}
                    </option>
                  </select>
                </div>
              </div>

              <FeedbackInput
                :label="t('ticket.create.fields.searchServices')"
                input-id="service-search"
                :state="errors.service ? 'error' : 'idle'"
                :error="errors.service"
              >
                <template #default="{ inputId }">
                  <div class="relative max-w-md">
                    <Search
                      :size="16"
                      class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
                      aria-hidden="true"
                    />
                    <input
                      :id="inputId"
                      v-model.trim="serviceSearch"
                      type="search"
                      class="input pl-8.5 sm:pl-9 text-xs sm:text-sm h-9 sm:h-9.5 w-full"
                      :placeholder="
                        t('ticket.create.fields.serviceSearchPlaceholder')
                      "
                      autocomplete="off"
                    />
                  </div>
                </template>
              </FeedbackInput>

              <p
                v-if="!searchActive"
                class="text-xs text-muted-foreground mb-2"
              >
                {{
                  t("ticket.create.fields.showingOf", {
                    shown: displayedServices.length,
                    total: filteredServices.length,
                  })
                }}<span
                  v-if="filteredServices.length > displayedServices.length"
                  >{{ t("ticket.create.fields.typeToFilter") }}</span
                >
              </p>
              <div
                v-if="searchActive && matchingOffices.length > 0"
                class="mb-4 sm:mb-5"
              >
                <h3
                  class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-3"
                >
                  {{ t("ticket.create.fields.matchingOffices", "Offices") }}
                </h3>
                <div class="grid gap-3 sm:grid-cols-2">
                  <button
                    v-for="office in matchingOffices"
                    :key="office.id ?? office.name"
                    type="button"
                    class="w-full flex items-center gap-2.5 sm:gap-3 rounded-xl border border-border bg-card p-3 sm:p-3.5 text-left transition-all duration-200 hover:border-primary/40 hover:bg-primary/5 hover:shadow-sm group cursor-pointer"
                    @click="
                      selectedOffice = office.name;
                      serviceSearch = '';
                    "
                  >
                    <div
                      class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground group-hover:bg-primary/10 group-hover:text-primary transition-colors"
                    >
                      <Building2 :size="18" aria-hidden="true" />
                    </div>
                    <div class="flex-1 min-w-0 pr-2">
                      <span
                        class="block font-semibold text-sm text-foreground truncate group-hover:text-primary transition-colors"
                        >{{ office.name }}</span
                      >
                      <span
                        v-if="office.code"
                        class="block text-xs text-muted-foreground truncate mt-0.5"
                        >{{ office.code }}</span
                      >
                    </div>
                    <ChevronRight
                      :size="16"
                      class="text-muted-foreground/40 group-hover:text-primary/60 transition-colors"
                    />
                  </button>
                </div>
              </div>

              <div
                v-if="searchActive && filteredServices.length > 0"
                class="mb-3"
              >
                <h3
                  class="text-xs font-semibold uppercase tracking-wider text-muted-foreground"
                >
                  {{ t("ticket.create.fields.matchingServices", "Services") }}
                </h3>
              </div>

              <div class="grid gap-3 sm:grid-cols-2">
                <button
                  v-for="service in displayedServices"
                  :key="service.id"
                  type="button"
                  :class="[
                    'w-full flex items-start gap-2.5 sm:gap-3 rounded-xl border p-3 sm:p-3.5 text-left transition-all duration-200 relative overflow-hidden group cursor-pointer',
                    selectedService?.id === service.id
                      ? 'border-primary bg-primary/5 ring-1 ring-primary shadow-sm'
                      : 'border-border bg-card hover:border-primary/40 hover:bg-muted/40 hover:shadow-sm',
                  ]"
                  @click="selectedService = service"
                >
                  <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground group-hover:bg-primary/10 group-hover:text-primary transition-colors mt-0.5"
                  >
                    <Layers :size="18" aria-hidden="true" />
                  </div>
                  <div class="flex-1 min-w-0 pr-6">
                    <span
                      class="block font-semibold text-xs sm:text-sm text-foreground mb-0.5 sm:mb-1 truncate"
                      >{{ service.name }}</span
                    >
                    <span
                      class="block text-[11px] sm:text-xs text-muted-foreground line-clamp-2 text-pretty leading-relaxed"
                    >
                      {{
                        service.description ||
                        t("ticket.create.fields.noDescription")
                      }}
                    </span>
                    <span
                      v-if="service.office?.name && !selectedOffice"
                      class="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground/80 bg-muted/50 px-2 py-0.5 rounded"
                    >
                      <Building2 :size="12" aria-hidden="true" />
                      {{ service.office.name }}
                    </span>
                  </div>

                  <div
                    v-if="selectedService?.id === service.id"
                    class="absolute top-4 right-4 text-primary"
                  >
                    <CheckCircle2 :size="20" class="fill-primary/20" />
                  </div>
                </button>

                <div class="col-span-full">
                  <EmptyState
                    v-if="searchActive && filteredServices.length === 0"
                    :title="t('ticket.create.fields.noMatchTitle')"
                    :description="
                      selectedOffice
                        ? t('ticket.create.fields.noMatchDescFiltered', {
                            office: selectedOffice,
                          })
                        : t('ticket.create.fields.noMatchDesc')
                    "
                  >
                    <template #icon><Search :size="22" /></template>
                    <template #actions>
                      <button
                        type="button"
                        class="btn btn-ghost mt-2"
                        @click="
                          serviceSearch = '';
                          selectedOffice = null;
                        "
                      >
                        {{ t("ticket.create.fields.clearFilters") }}
                      </button>
                    </template>
                  </EmptyState>
                </div>
              </div>

              <!-- Services Pagination Footer -->
              <AppPagination
                v-if="serviceTotalPages > 1"
                :current-page="servicePage"
                :total-pages="serviceTotalPages"
                :total-items="filteredServices.length"
                item-label="services"
                custom-class="mt-4 pt-3 border-t-0 p-0"
                @change="(p) => (servicePage = p)"
              />
            </div>

            <div
              v-if="selectedOfficeClosed"
              class="warning-strip !py-2 !px-3 !text-xs mt-4"
              role="alert"
            >
              <Clock :size="16" aria-hidden="true" />
              <span>{{
                t("ticket.create.officeClosed", {
                  office: officeClosedName,
                  open: officeOpenTime,
                  close: officeCloseTime,
                })
              }}</span>
            </div>
          </div>

          <!-- Step 2: Details & Attachments -->
          <div
            v-else-if="currentStep === 2"
            class="space-y-4 sm:space-y-5 animate-in fade-in slide-in-from-bottom-2 duration-300"
          >
            <div>
              <h2 class="text-base sm:text-lg font-semibold mb-0.5">
                {{ t("ticket.create.sections.detailsAttachments") }}
              </h2>
              <p class="text-sm text-muted-foreground">
                Provide a clear title and description. Attachments are optional.
              </p>
            </div>

            <div class="space-y-5 w-full">
              <FeedbackInput
                :label="t('ticket.create.fields.title')"
                input-id="ticket-title"
                :state="errors.title ? 'error' : 'idle'"
                :error="errors.title"
              >
                <template #default>
                  <input
                    id="ticket-title"
                    v-model.trim="form.title"
                    type="text"
                    class="input text-xs sm:text-sm py-2 sm:py-2.5 h-9 sm:h-10"
                    maxlength="255"
                    :placeholder="t('ticket.create.fields.titlePlaceholder')"
                  />
                </template>
              </FeedbackInput>

              <FeedbackInput
                :label="t('ticket.create.fields.description')"
                input-id="ticket-description"
                :state="errors.description ? 'error' : 'idle'"
                :error="errors.description"
              >
                <template #default>
                  <textarea
                    id="ticket-description"
                    v-model.trim="form.description"
                    class="input min-h-[140px] sm:min-h-[180px] resize-y text-xs sm:text-sm py-2 sm:py-2.5 leading-relaxed"
                    maxlength="5000"
                    :placeholder="
                      t('ticket.create.fields.descriptionPlaceholder')
                    "
                  />
                  <div class="flex justify-between items-center mt-1.5">
                    <div class="flex gap-2 text-xs"></div>
                    <div
                      class="text-xs font-medium"
                      :class="
                        form.description.length > 4900
                          ? 'text-destructive'
                          : 'text-muted-foreground'
                      "
                    >
                      {{ form.description.length }} / 5000
                    </div>
                  </div>
                </template>
              </FeedbackInput>
            </div>

            <div class="border-t border-border pt-4 sm:pt-5">
              <h3 class="text-lg font-semibold mb-1">
                {{ t("ticket.create.sections.attachments") }}
              </h3>
              <p class="text-xs sm:text-sm text-muted-foreground mb-3 sm:mb-4">
                Upload screenshots or documents related to your request.
              </p>

              <div v-if="!canAttach" class="max-w-2xl">
                <div class="info-strip">
                  <Info :size="18" aria-hidden="true" />
                  <span>You do not have permission to attach files.</span>
                </div>
              </div>
              <div v-else class="space-y-3 w-full">
                <DragDropZone
                  v-model="dropZoneFiles"
                  :prompt="t('ticket.create.attachments.dropPrompt')"
                  accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                  :multiple="true"
                  :max-size="10 * 1024 * 1024"
                  @files-dropped="onFilesDropped"
                  @file-removed="onFileRemoved"
                >
                  <template #hint>
                    {{ t("ticket.create.attachments.dropHint") }}<br />
                    {{ t("ticket.create.attachments.allowedTypes") }}
                  </template>
                </DragDropZone>

                <p
                  v-if="errors.files"
                  class="mt-1 text-sm font-medium text-destructive"
                >
                  {{ errors.files }}
                </p>
              </div>
            </div>
          </div>

          <!-- Step 3: Review & Submit -->
          <div
            v-else-if="currentStep === 3"
            class="space-y-4 sm:space-y-5 animate-in fade-in slide-in-from-bottom-2 duration-300"
          >
            <div>
              <h2 class="text-base sm:text-lg font-semibold mb-0.5">
                {{ t("ticket.create.review.review") }}
              </h2>
              <p class="text-sm text-muted-foreground">
                Double-check your ticket details before submitting.
              </p>
            </div>

            <div class="space-y-4 sm:space-y-5 w-full">
              <div
                class="border rounded-xl overflow-hidden bg-card shadow-sm divide-y"
              >
                <!-- Review Office -->
                <div
                  v-if="selectedService?.office?.name"
                  class="p-3 sm:p-4.5 relative group flex items-start gap-2.5 sm:gap-4 transition-colors hover:bg-muted/30"
                >
                  <div
                    class="mt-0.5 shrink-0 bg-primary/10 p-2 sm:p-2.5 rounded-lg sm:rounded-xl text-primary flex items-center justify-center"
                  >
                    <Building2
                      :size="16"
                      class="sm:size-5"
                      aria-hidden="true"
                    />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex-1 min-w-0">
                        <h3
                          class="text-[10px] sm:text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-1"
                        >
                          Office
                        </h3>
                        <p
                          class="font-medium text-foreground text-sm sm:text-base break-words leading-snug"
                        >
                          {{ selectedService?.office?.name }}
                        </p>
                      </div>
                      <button
                        @click="goToStep(1)"
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline focus:underline transition-opacity whitespace-nowrap mt-0.5 shrink-0"
                      >
                        Edit
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Review Service -->
                <div
                  class="p-3 sm:p-4.5 relative group flex items-start gap-2.5 sm:gap-4 transition-colors hover:bg-muted/30"
                >
                  <div
                    class="mt-0.5 shrink-0 bg-primary/10 p-2 sm:p-2.5 rounded-lg sm:rounded-xl text-primary flex items-center justify-center"
                  >
                    <Layers :size="16" class="sm:size-5" aria-hidden="true" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex-1 min-w-0">
                        <h3
                          class="text-[10px] sm:text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-1"
                        >
                          Service
                        </h3>
                        <p
                          class="font-medium text-foreground text-sm sm:text-base break-words leading-snug"
                        >
                          {{ selectedService?.name }}
                        </p>
                      </div>
                      <button
                        @click="goToStep(1)"
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline focus:underline transition-opacity whitespace-nowrap mt-0.5 shrink-0"
                      >
                        Edit
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Review Details -->
                <div
                  class="p-3 sm:p-4.5 relative group flex items-start gap-2.5 sm:gap-4 transition-colors hover:bg-muted/30"
                >
                  <div
                    class="mt-0.5 shrink-0 bg-primary/10 p-2 sm:p-2.5 rounded-lg sm:rounded-xl text-primary flex items-center justify-center"
                  >
                    <FileText :size="16" class="sm:size-5" aria-hidden="true" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex-1 min-w-0">
                        <h3
                          class="text-[10px] sm:text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-1"
                        >
                          Details
                        </h3>
                        <p
                          class="font-medium text-foreground text-sm sm:text-base mb-1.5 break-words leading-snug"
                        >
                          {{ form.title }}
                        </p>
                        <p
                          class="text-xs sm:text-sm text-muted-foreground whitespace-pre-wrap leading-relaxed break-words"
                        >
                          {{ form.description }}
                        </p>
                      </div>
                      <button
                        @click="goToStep(2)"
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline focus:underline transition-opacity whitespace-nowrap mt-0.5 shrink-0"
                      >
                        Edit
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Review Attachments -->
                <div
                  v-if="dropZoneFiles.length > 0"
                  class="p-3 sm:p-4.5 relative group flex items-start gap-2.5 sm:gap-4 transition-colors hover:bg-muted/30"
                >
                  <div
                    class="mt-0.5 shrink-0 bg-primary/10 p-2 sm:p-2.5 rounded-lg sm:rounded-xl text-primary flex items-center justify-center"
                  >
                    <Paperclip
                      :size="16"
                      class="sm:size-5"
                      aria-hidden="true"
                    />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex-1 min-w-0">
                        <h3
                          class="text-[10px] sm:text-[11px] font-bold text-muted-foreground uppercase tracking-widest mb-2 sm:mb-3"
                        >
                          Attachments
                        </h3>
                        <DragDropZone
                          :modelValue="dropZoneFiles"
                          :readonly="true"
                          :hideDropzone="true"
                        />
                      </div>
                      <button
                        @click="goToStep(2)"
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline focus:underline opacity-100 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 transition-opacity whitespace-nowrap mt-0.5"
                      >
                        Edit
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-if="submitError"
                class="error-strip text-xs sm:text-sm p-2.5 sm:p-3 rounded-lg flex items-start gap-2"
                role="alert"
              >
                <AlertCircle
                  :size="16"
                  class="shrink-0 mt-0.5"
                  aria-hidden="true"
                />
                <span class="leading-relaxed">{{ submitError }}</span>
              </div>
            </div>
          </div>
        </div>
        <!-- /Main Content Area -->

        <!-- Footer Actions -->
        <div
          class="px-3 sm:px-6 md:px-8 py-2 sm:py-2.5 border-t bg-muted/5 flex items-center justify-between gap-1.5 sm:gap-2.5 min-w-0"
        >
          <button
            v-if="currentStep > 1"
            type="button"
            class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
            @click="prevStep"
          >
            Previous
          </button>
          <div v-else></div>
          <!-- Spacer -->

          <div
            class="flex items-center gap-1.5 sm:gap-2.5 flex-wrap justify-end"
          >
            <RouterLink
              to="/tickets"
              class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto text-muted-foreground transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
            >
              Cancel
            </RouterLink>
            <button
              v-if="currentStep < 3"
              type="button"
              class="btn btn-primary text-xs sm:text-sm px-3 sm:px-4 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto min-w-[70px] sm:min-w-[90px] transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
              @click="nextStep"
            >
              Next
            </button>
            <button
              v-else
              type="submit"
              class="btn btn-primary text-xs sm:text-sm px-3 sm:px-4 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto min-w-[90px] sm:min-w-[110px] transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
              :class="{
                'animate-pulse motion-reduce:animate-none': submitSuccess,
              }"
              :disabled="tickets.loading || selectedOfficeClosed"
            >
              <Loader2
                v-if="tickets.loading"
                :size="14"
                class="animate-spin"
                aria-hidden="true"
              />
              <Send
                v-else
                :size="13"
                class="sm:size-[14px]"
                aria-hidden="true"
              />
              <span>{{ t("ticket.create.review.submit") }}</span>
            </button>
          </div>
        </div>
      </form>
    </template>

    <AppConfirmDialog
      v-model:open="showUnsavedChangesModal"
      title="Unsaved Changes"
      description="You have unsaved changes. Are you sure you want to leave?"
      confirm-label="Leave"
      cancel-label="Stay"
      tone="default"
      @confirm="confirmLeave"
      @cancel="cancelLeave"
    />

    <!-- Pending Evaluation Modal -->
    <Teleport to="body">
      <Transition name="eval-modal">
        <div
          v-if="showEvalModal"
          class="fixed inset-0 z-[60] flex items-center justify-center px-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="eval-modal-title"
        >
          <div
            class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
            aria-hidden="true"
          />
          <div
            class="editorial-card relative w-full max-w-md rounded-xl shadow-2xl outline-none grain flex flex-col overflow-hidden"
          >
            <div class="p-6 text-center">
              <div
                class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-violet-100 dark:bg-violet-900/30"
              >
                <Star
                  :size="28"
                  class="text-violet-500 dark:text-violet-400"
                  fill="currentColor"
                />
              </div>

              <h2
                id="eval-modal-title"
                class="text-lg font-semibold text-foreground"
              >
                {{ t("evaluationPrompt.modal.title") }}
              </h2>
              <p class="mt-2 text-sm text-muted-foreground leading-relaxed">
                {{ t("evaluationPrompt.modal.description") }}
              </p>

              <!-- Pending ticket info -->
              <div
                v-if="pendingEvalTicket"
                class="mt-4 rounded-lg border border-border bg-muted/30 p-3 text-left"
              >
                <p class="text-sm font-medium text-foreground truncate">
                  {{ pendingEvalTicket.ticket_title || "Untitled Ticket" }}
                </p>
                <div
                  class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                >
                  <span
                    v-if="pendingEvalTicket.service_name"
                    class="flex items-center gap-1"
                  >
                    <Briefcase :size="11" class="shrink-0" />
                    {{ pendingEvalTicket.service_name }}
                  </span>
                  <span
                    v-if="pendingEvalTicket.office_name"
                    class="flex items-center gap-1"
                  >
                    <Building2 :size="11" class="shrink-0" />
                    {{ pendingEvalTicket.office_name }}
                  </span>
                </div>
              </div>

              <p class="mt-3 text-[11px] text-muted-foreground/70">
                {{ t("evaluationPrompt.complianceNote") }}
              </p>
            </div>

            <div class="px-6 pb-6 flex gap-3">
              <button
                type="button"
                class="btn btn-ghost flex-1"
                @click="dismissEvalModal"
              >
                {{ t("evaluationPrompt.modal.later") }}
              </button>
              <RouterLink
                v-if="pendingEvalTicket"
                :to="`/tickets/${pendingEvalTicket.ticket_id}/evaluate`"
                class="btn btn-primary flex-1 inline-flex items-center justify-center gap-1.5"
              >
                <Star :size="14" />
                {{ t("evaluationPrompt.modal.evaluate") }}
              </RouterLink>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import { RouterLink, useRouter, onBeforeRouteLeave } from "vue-router";
import {
  AlertCircle,
  AlertTriangle,
  Check,
  CheckCircle2,
  Clock,
  Info,
  Loader2,
  Search,
  Send,
  Building2,
  ChevronRight,
  ChevronLeft,
  Briefcase,
  FileText,
  Paperclip,
  File,
  Layers,
  Star,
} from "lucide-vue-next";
import EmptyState from "@/components/EmptyState.vue";
import FeedbackInput from "@/components/animations/FeedbackInput.vue";
import DragDropZone from "@/components/animations/DragDropZone.vue";
import FileThumbnail from "@/components/FileThumbnail.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import AppPagination from "@/components/AppPagination.vue";
import { useOfficesStore } from "@/stores/offices";
import { useServicesStore } from "@/stores/services";
import { useTicketsStore } from "@/stores/tickets";
import { useUiStore } from "@/stores/ui";
import { useAuthStore } from "@/stores/auth";
import { useEvaluationsStore } from "@/stores/evaluations";
import { useI18n } from "@/composables/useI18n";
import { useCollection } from "@/composables/useCollection";
import { parseTime } from "@/composables/useARTACountdown";
import { apiErrorMessage } from "@/utils/format";

const router = useRouter();
const services = useServicesStore();
const tickets = useTicketsStore();
const offices = useOfficesStore();
const ui = useUiStore();
const auth = useAuthStore();
const evalStore = useEvaluationsStore();
const { t } = useI18n();

const canAttach = computed(() => auth.hasPermission("tickets.add.attachments"));

const isDocumentFile = (file) => {
  if (!file?.type && !file?.name) return false;
  return (
    file.type === "application/pdf" ||
    file.name?.endsWith(".pdf") ||
    file.type ===
      "application/vnd.openxmlformats-officedocument.wordprocessingml.document" ||
    file.name?.endsWith(".docx") ||
    file.name?.endsWith(".doc")
  );
};

// Surfaces the X-Spam-Warning header emitted by the SpamGuard
// middleware when the composite score is in the 20-39 warning tier.
const spamWarning = ref(null);

const selectedService = ref(null);
const selectedOffice = ref(null); // null = "All offices"

const currentStep = ref(1);

const steps = computed(() => [
  { id: 1, label: t("ticket.create.sections.service") },
  { id: 2, label: t("ticket.create.sections.detailsAttachments") },
  { id: 3, label: t("ticket.create.review.review") },
]);

// Unique offices extracted from loaded services and offices store
const availableOffices = computed(() => {
  const seen = new Map();
  for (const s of services.availableItems) {
    const office = s.office;
    if (office?.name && !seen.has(office.name)) {
      seen.set(office.name, office);
    }
  }
  if (offices.items && offices.items.length) {
    for (const o of offices.items) {
      if (o.name && o.active !== false && !seen.has(o.name)) {
        seen.set(o.name, o);
      }
    }
  }
  return Array.from(seen.values()).sort((a, b) =>
    (a.name || "").localeCompare(b.name || ""),
  );
});

// Reusable large-collection pattern (useCollection): the search box + "Show
// more" progressive disclosure keeps the service grid compact however many
// services exist. The office filter feeds the source; the composable then
// searches and pages over what remains.
const {
  query: serviceSearch,
  filtered: filteredServices,
  searchActive,
} = useCollection(
  computed(() => {
    const office = selectedOffice.value;
    return office
      ? services.availableItems.filter((s) => s.office?.name === office)
      : services.availableItems;
  }),
  {
    pageSize: 8,
    searchable: true,
    searchMin: 2,
    searchKeys: ["name", "description", "office.name"],
  },
);

const servicePage = ref(1);
const pageSize = 8;

const serviceTotalPages = computed(() => {
  return Math.ceil(filteredServices.value.length / pageSize);
});

const displayedServices = computed(() => {
  const start = (servicePage.value - 1) * pageSize;
  return filteredServices.value.slice(start, start + pageSize);
});

watch([serviceSearch, selectedOffice], () => {
  servicePage.value = 1;
});

const matchingOffices = computed(() => {
  if (!searchActive.value) return [];
  const q = serviceSearch.value.trim().toLowerCase();
  const seen = new Map();
  for (const s of services.availableItems) {
    if (s.office && s.office.name) {
      const officeName = s.office.name.toLowerCase();
      const officeCode = (s.office.code || "").toLowerCase();
      if (officeName.includes(q) || officeCode.includes(q)) {
        if (!seen.has(s.office.name)) seen.set(s.office.name, s.office);
      }
    }
  }
  return Array.from(seen.values()).sort((a, b) =>
    (a.name || "").localeCompare(b.name || ""),
  );
});

const DRAFT_KEY = `agapay_ticket_draft_${auth.user?.id ?? "anon"}`;

// DragDropZone managed list
const dropZoneFiles = ref([]);

const submitSuccess = ref(false);
const submitError = ref("");
const errors = reactive({ files: "", title: "", description: "", service: "" });
const form = reactive({
  title: "",
  description: "",
});

const showUnsavedChangesModal = ref(false);
let pendingRouteLeave = null;
const formIsDirty = ref(false);

// Watch form state to prompt before leaving
watch(
  [
    () => form.title,
    () => form.description,
    () => selectedService.value,
    () => dropZoneFiles.value,
  ],
  ([title, description, service, files]) => {
    formIsDirty.value =
      !!title || !!description || !!service || files.length > 0;
  },
  { deep: true },
);

onBeforeRouteLeave((to, from, next) => {
  if (formIsDirty.value && !submitSuccess.value) {
    pendingRouteLeave = next;
    showUnsavedChangesModal.value = true;
  } else {
    next();
  }
});

function confirmLeave() {
  showUnsavedChangesModal.value = false;
  if (pendingRouteLeave) {
    pendingRouteLeave();
    pendingRouteLeave = null;
  }
}

function cancelLeave() {
  showUnsavedChangesModal.value = false;
  if (pendingRouteLeave) {
    pendingRouteLeave(false);
    pendingRouteLeave = null;
  }
}

const isChecking = ref(true);
const canCreateCheck = ref({ allowed: true, reason: null });
const showEvalModal = ref(false);
const pendingEvalTicket = ref(null);
const selectedOfficeClosed = ref(false);
const officeClosedName = ref("");
const officeOpenTime = ref("");
const officeCloseTime = ref("");

function formatTime12(str) {
  if (!str) return "";
  const parts = str.split(":");
  if (parts.length < 2) return str;
  let h = parseInt(parts[0], 10);
  const m = parts[1];
  const ampm = h >= 12 ? "PM" : "AM";
  if (h > 12) h -= 12;
  else if (h === 0) h = 12;
  return `${h}:${m} ${ampm}`;
}

function nextStep() {
  errors.service = "";
  errors.title = "";
  errors.description = "";

  if (currentStep.value === 1) {
    if (!selectedService.value) {
      errors.service = t("ticket.create.fields.selectService");
      ui.toastError(errors.service);
      return;
    }
  } else if (currentStep.value === 2) {
    let hasErrors = false;
    if (form.title.trim().length < 5) {
      errors.title = t("ticket.create.fields.titleRequired");
      ui.toastError(errors.title);
      hasErrors = true;
    }
    if (form.description.trim().length < 10) {
      errors.description = t("ticket.create.fields.descriptionRequired");
      ui.toastError(errors.description);
      hasErrors = true;
    }
    if (hasErrors) return;
  }

  if (currentStep.value < 3) {
    currentStep.value++;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
}

function prevStep() {
  if (currentStep.value > 1) {
    currentStep.value--;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
}

function goToStep(step) {
  if (step < currentStep.value) {
    currentStep.value = step;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
}

watch(selectedService, async (svc) => {
  selectedOfficeClosed.value = false;
  officeClosedName.value = "";
  officeOpenTime.value = "";
  officeCloseTime.value = "";
  if (!svc?.office_id) return;
  const offId = svc.office_id;
  if (!offices.items.find((o) => o.id === offId)) {
    try {
      await offices.fetchOffice(offId);
    } catch {
      return;
    }
  }
  const office = offices.items.find((o) => o.id === offId);
  const schedule = office?.schedules;
  if (!schedule || !Array.isArray(schedule) || schedule.length === 0) return;
  const now = new Date();
  const ph = new Date(now.toLocaleString("en-US", { timeZone: "Asia/Manila" }));
  const day = ph.getDay();
  const minutes = ph.getHours() * 60 + ph.getMinutes();
  const daySch = schedule.find((s) => s.day_of_week === day);
  if (!daySch || daySch.is_closed) {
    selectedOfficeClosed.value = true;
    officeClosedName.value = office?.name ?? "";
    officeOpenTime.value = formatTime12(daySch?.open_time ?? "");
    officeCloseTime.value = formatTime12(daySch?.close_time ?? "");
    return;
  }
  const open = parseTime(daySch.open_time);
  const close = parseTime(daySch.close_time);
  if (minutes < open || minutes >= close) {
    selectedOfficeClosed.value = true;
    officeClosedName.value = office?.name ?? "";
    officeOpenTime.value = formatTime12(daySch.open_time ?? "");
    officeCloseTime.value = formatTime12(daySch.close_time ?? "");
  }
});

watch(
  () => services.availableVersion,
  () => {
    loadServices();
  },
);

onMounted(async () => {
  const [check] = await Promise.all([
    tickets.checkCanCreate(),
    loadServices(),
    offices.fetchOffices().catch(() => {}),
  ]);
  canCreateCheck.value = check;
  isChecking.value = false;
  if (canCreateCheck.value.allowed) {
    try {
      const draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY));
      if (draft) {
        form.title = draft.title || "";
        form.description = draft.description || "";
        if (draft.selectedService)
          selectedService.value = draft.selectedService;
      }
    } catch {
      // Ignore parse errors
    }

    // Check for pending evaluations
    try {
      await evalStore.fetchMyEvaluations();
      const pending = evalStore.my?.pending;
      if (pending && pending.length > 0) {
        pendingEvalTicket.value = pending[0];
        showEvalModal.value = true;
      }
    } catch {
      // Non-critical — don't block ticket creation
    }
  }
});

function dismissEvalModal() {
  showEvalModal.value = false;
}

watch(
  [form, selectedService],
  () => {
    sessionStorage.setItem(
      DRAFT_KEY,
      JSON.stringify({
        title: form.title,
        description: form.description,
        selectedService: selectedService.value,
      }),
    );
  },
  { deep: true },
);

async function loadServices() {
  try {
    await services.fetchAvailableServices({ per_page: 500 });
  } catch {
    // Store exposes the error near the service list.
  }
}

function onFilesDropped(items) {
  // Handled by DragDropZone v-model automatically
}

function onFileRemoved(id) {
  // Handled by DragDropZone v-model automatically
}

function handlePaste(event) {
  const target = event.target;
  if (!event?.clipboardData?.files?.length) return;
  if (target && (target.tagName === "INPUT" || target.tagName === "TEXTAREA"))
    return;
  if (!canAttach.value) return;
  event.preventDefault();
  const scrollY = window.scrollY;
  const incoming = Array.from(event.clipboardData.files);
  const stamped = incoming.map((f) => ({
    id: `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`,
    name: f.name,
    size: f.size,
    type: f.type,
    raw: f,
  }));
  requestAnimationFrame(() => {
    dropZoneFiles.value = [...dropZoneFiles.value, ...stamped];
    requestAnimationFrame(() => {
      window.scrollTo({ top: scrollY, behavior: "instant" });
    });
  });
}

async function submit() {
  errors.files = "";
  submitError.value = "";
  spamWarning.value = null;

  let hasErrors = false;

  // Attachments are optional. We only validate the per-file size
  if (canAttach.value) {
    const oversized = dropZoneFiles.value.find(
      (file) => file.size > 10 * 1024 * 1024,
    );
    if (oversized) {
      errors.files = t("ticket.create.attachments.oversize", {
        name: oversized.name,
      });
      ui.toastError(errors.files);
      hasErrors = true;
    }
  }

  if (hasErrors) return;

  try {
    const rawFiles = dropZoneFiles.value.map((f) => f.raw);
    let payload;
    if (rawFiles.length > 0) {
      payload = new FormData();
      payload.append("service_id", selectedService.value.id);
      payload.append("title", form.title);
      payload.append("description", form.description);
      rawFiles.forEach((file) => payload.append("files[]", file));
    } else {
      payload = {
        service_id: selectedService.value.id,
        title: form.title,
        description: form.description,
      };
    }

    const ticket = await tickets.createTicket(payload);
    ui.toastSuccess(t("ticket.create.review.submitSuccess"));
    services.invalidateAvailableCache();

    // Capture the spam warning header (if any) so the banner
    // above the form can show it for the rest of the session.
    const warning = ticket?.__response?.headers?.["x-spam-warning"];
    if (warning) {
      const score = String(warning).match(/score=(\d+)/);
      spamWarning.value = score ? Number(score[1]) : String(warning);
    }

    // Trigger the success pulse briefly before navigation
    submitSuccess.value = true;

    // Optionally, clear the draft once successful
    sessionStorage.removeItem(DRAFT_KEY);
    setTimeout(async () => {
      await router.push(`/tickets/${ticket.id}`);
    }, 350);
  } catch (err) {
    submitError.value = apiErrorMessage(
      err,
      t("ticket.create.review.submitFailed"),
    );
    submitSuccess.value = false;
    ui.toastError(submitError.value);
  }
}
</script>

<style scoped>
.eval-modal-enter-active {
  transition: opacity 200ms ease-out;
}
.eval-modal-leave-active {
  transition: opacity 150ms ease-in;
}
.eval-modal-enter-from,
.eval-modal-leave-to {
  opacity: 0;
}
.eval-modal-enter-active > :last-child {
  transition: transform 250ms cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.eval-modal-leave-active > :last-child {
  transition: transform 150ms ease-in;
}
.eval-modal-enter-from > :last-child,
.eval-modal-leave-to > :last-child {
  transform: translateY(16px) scale(0.95);
}

@media (prefers-reduced-motion: reduce) {
  .eval-modal-enter-active,
  .eval-modal-leave-active,
  .eval-modal-enter-active > :last-child,
  .eval-modal-leave-active > :last-child {
    transition: none !important;
  }
}
</style>
