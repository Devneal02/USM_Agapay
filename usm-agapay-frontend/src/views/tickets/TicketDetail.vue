<template>
  <div class="app-page 2xl:max-w-[1600px]">
    <AppPageHeader
      v-if="!tickets.loading || ticket"
      :kicker="t('ticket.detail.kicker')"
      :title="ticket?.title ?? t('ticket.detail.fallbackTitle', { id })"
      show-back
    >
      <template #title>
        <span class="break-words min-w-0">{{ ticket?.title ?? t('ticket.detail.fallbackTitle', { id }) }}</span>
        <StatusBadge v-if="ticket" :status="ticket.status" class="shrink-0" />
      </template>
      <template #subtitle>
        <div class="flex flex-col gap-4 mt-3">
          <!-- Description -->
          <p
            v-if="ticket?.description"
            class="text-xs sm:text-sm md:text-base text-foreground/90 whitespace-pre-wrap leading-relaxed"
          >
            {{ ticket.description }}
          </p>

          <!-- Metadata Pills -->
          <div
            class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs text-muted-foreground"
          >
            <span
              class="inline-flex items-center gap-1 sm:gap-1.5 bg-muted px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md sm:rounded-full text-[11px] sm:text-xs font-medium max-w-full"
              :title="id"
            >
              <Hash :size="12" class="shrink-0" />
              <span class="truncate">{{ id }}</span>
            </span>
            <span
              v-if="ticket?.service"
              class="inline-flex items-center gap-1 sm:gap-1.5 bg-muted px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md sm:rounded-full text-[11px] sm:text-xs font-medium max-w-full"
              :title="ticket.service.name"
            >
              <Layers :size="12" class="shrink-0" />
              <span class="truncate">{{ ticket.service.name }}</span>
            </span>
            <span
              v-if="ticket?.current_office"
              class="inline-flex items-center gap-1 sm:gap-1.5 bg-muted px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md sm:rounded-full text-[11px] sm:text-xs font-medium max-w-full"
              :title="ticket.current_office.name"
            >
              <Building2 :size="12" class="shrink-0" />
              <span class="truncate">{{ ticket.current_office.name }}</span>
            </span>
            <span
              v-if="ticket?.assignment?.staff"
              class="inline-flex items-center gap-1 sm:gap-1.5 bg-blue-500/10 text-blue-700 dark:text-blue-300 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md sm:rounded-full text-[11px] sm:text-xs font-medium max-w-full"
              :title="maskName(ticket.assignment.staff.name, ticket.assignment.staff.role)"
            >
              <UserCheck :size="12" class="shrink-0" />
              <span class="truncate">{{
                maskName(
                  ticket.assignment.staff.name,
                  ticket.assignment.staff.role,
                )
              }}</span>
            </span>
          </div>

          <!-- Initial Attachments -->
          <div
            v-if="initialAttachments.length > 0"
            class="mt-1"
          >

            <div class="flex flex-wrap gap-2">
              <div
                v-for="attachment in initialAttachments"
                :key="attachment.id"
                class="flex items-center gap-2 sm:gap-2.5 bg-card border border-border rounded-lg px-2.5 sm:px-3 py-1.5 sm:py-2 w-full sm:max-w-xs group hover:border-primary/30 transition-colors cursor-default"
              >
                <div class="shrink-0 w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-primary/10 text-primary flex items-center justify-center">
                  <FileText :size="16" />
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-xs sm:text-sm font-medium text-foreground truncate" :title="attachment.original_name">
                    {{ attachment.original_name }}
                  </p>
                  <p class="text-[10px] sm:text-[11px] text-muted-foreground font-medium">
                    {{ bytes(attachment.size_bytes) }}
                  </p>
                </div>
                <button
                  type="button"
                  class="shrink-0 p-1.5 text-muted-foreground hover:text-primary hover:bg-primary/10 rounded-md transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                  :aria-label="t('common.download', 'Download')"
                  @click="downloadAttachment(attachment)"
                >
                  <Download :size="14" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </template>
      <template #actions>
        <div
          v-if="activeActions.length > 0"
          class="flex items-center gap-1.5 sm:gap-2 justify-end relative"
        >
          <!-- Primary Action Button (always shown directly on all screen sizes) -->
          <button
            v-if="primaryAction"
            type="button"
            :class="[
              'btn text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none shrink-0',
              buttonClass(primaryAction.variant),
            ]"
            :disabled="tickets.loading"
            @click="primaryAction.handler"
          >
            <component :is="primaryAction.icon" :size="14" class="sm:size-[15px]" aria-hidden="true" />
            <span>{{ primaryAction.label }}</span>
          </button>

          <!-- Direct Secondary Action on desktop when exactly 2 actions exist -->
          <template v-if="activeActions.length === 2">
            <button
              v-for="action in secondaryActions"
              :key="action.id"
              type="button"
              :class="[
                'hidden sm:inline-flex btn text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none shrink-0',
                buttonClass(action.variant),
              ]"
              :disabled="tickets.loading"
              @click="action.handler"
            >
              <component :is="action.icon" :size="14" class="sm:size-[15px]" aria-hidden="true" />
              <span>{{ action.label }}</span>
            </button>
          </template>

          <!-- Direct Secondary Action on desktop when 3+ actions exist (e.g. Transfer in submitted state) -->
          <template v-else-if="activeActions.length >= 3 && desktopSecondaryAction">
            <button
              type="button"
              :class="[
                'hidden sm:inline-flex btn text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none shrink-0',
                buttonClass(desktopSecondaryAction.variant),
              ]"
              :disabled="tickets.loading"
              @click="desktopSecondaryAction.handler"
            >
              <component :is="desktopSecondaryAction.icon" :size="14" class="sm:size-[15px]" aria-hidden="true" />
              <span>{{ desktopSecondaryAction.label }}</span>
            </button>
          </template>

          <!-- Overflow / More Actions Dropdown -->
          <div
            v-if="hasDropdownActions"
            v-click-outside="closeActionsDropdown"
            class="relative inline-block"
            :class="dropdownWrapperClass"
          >
            <button
              type="button"
              :class="[
                'btn btn-ghost border border-border text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto flex items-center justify-center rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground transition-all duration-150 active:scale-95 motion-reduce:transition-none shrink-0',
                actionsDropdownOpen ? 'bg-muted text-foreground ring-2 ring-primary/40' : '',
              ]"
              :aria-label="t('common.moreActions', 'More actions')"
              :title="t('common.moreActions', 'More actions')"
              :aria-expanded="actionsDropdownOpen"
              aria-haspopup="true"
              @click="actionsDropdownOpen = !actionsDropdownOpen"
              @keydown.esc="actionsDropdownOpen = false"
            >
              <MoreHorizontal :size="15" aria-hidden="true" />
            </button>

            <!-- Dropdown Menu Panel -->
            <Transition
              enter-active-class="transition ease-out duration-100"
              enter-from-class="transform opacity-0 scale-95"
              enter-to-class="transform opacity-100 scale-100"
              leave-active-class="transition ease-in duration-75"
              leave-from-class="transform opacity-100 scale-100"
              leave-to-class="transform opacity-0 scale-95"
            >
              <div
                v-if="actionsDropdownOpen"
                role="menu"
                class="absolute right-0 top-full mt-1.5 min-w-[170px] sm:min-w-[190px] z-50 bg-popover border border-border rounded-xl shadow-xl py-1 origin-top-right text-popover-foreground"
                @click.stop
              >
                <div class="px-3 py-1 border-b border-border/70 mb-1">
                  <span class="text-[10px] uppercase tracking-wider text-muted-foreground font-semibold">
                    {{ t('common.actions', 'Actions') }}
                  </span>
                </div>

                <template v-for="action in dropdownActions" :key="action.id">
                  <div
                    v-if="action.variant === 'danger' && dropdownActions.length > 1"
                    :class="['my-1 border-t border-border/60', action.showOnDesktopDirectly ? 'sm:hidden' : '']"
                  />
                  <button
                    type="button"
                    role="menuitem"
                    :class="[
                      'w-full flex items-center gap-2.5 px-3 py-2 text-xs sm:text-sm font-medium transition-colors text-left rounded-lg mx-auto max-w-[calc(100%-8px)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                      action.showOnDesktopDirectly ? 'sm:hidden' : '',
                      action.variant === 'danger'
                        ? 'text-red-600 dark:text-red-400 hover:bg-red-500/10'
                        : action.variant === 'warning'
                          ? 'text-amber-700 dark:text-amber-400 hover:bg-amber-500/10'
                          : 'text-foreground hover:bg-muted'
                    ]"
                    :disabled="tickets.loading"
                    @click="executeDropdownAction(action)"
                  >
                    <component
                      :is="action.icon"
                      :size="15"
                      :class="[
                        'shrink-0',
                        action.variant === 'danger'
                          ? 'text-red-500'
                          : action.variant === 'warning'
                            ? 'text-amber-600 dark:text-amber-400'
                            : 'text-muted-foreground'
                      ]"
                      aria-hidden="true"
                    />
                    <span>{{ action.label }}</span>
                  </button>
                </template>
              </div>
            </Transition>
          </div>
        </div>
      </template>
    </AppPageHeader>

    <div
      v-if="renderError"
      class="m-4 p-4 bg-red-100 text-red-900 border border-red-500 rounded-lg"
    >
      <h3 class="font-bold">Vue Rendering Error:</h3>
      <pre class="mt-2 whitespace-pre-wrap">{{
        renderError.message || renderError
      }}</pre>
      <pre class="mt-2 text-sm text-red-700/80 overflow-x-auto">{{ renderError.stack }}</pre>
    </div>

    <div
      v-if="!ticket && actionError"
      class="m-4 p-4 bg-red-100 text-red-900 border border-red-500 rounded-lg"
    >
      <h3 class="font-bold">
        {{ t("ticket.detail.errors.loadFailed", "Failed to load ticket") }}
      </h3>
      <p class="mt-2 text-sm">{{ actionError }}</p>
    </div>
    <div
      v-else-if="!ticket && !tickets.loading"
      class="panel panel-body text-sm text-muted-foreground"
    >
      {{ t("ticket.detail.notFound", "Ticket not found.") }}
    </div>
    <div v-else-if="ticket" class="grid min-w-0 gap-4 lg:grid-cols-12">
      <div class="space-y-4 order-2 lg:order-2 lg:col-span-4 xl:col-span-3">
        <section
          v-if="ticket.arta_metric && !auth.isClient && ['open', 'in_progress', 'submitted'].includes(ticket.status)"
          :class="[
            'relative overflow-hidden rounded-xl border px-3.5 sm:px-5 py-3 sm:py-4 flex items-start gap-3',
            ticket.arta_metric.breached
              ? 'border-red-300/60 bg-red-50 dark:bg-red-500/10'
              : ticket.arta_metric.warned_at
                ? 'border-amber-300/60 bg-amber-50 dark:bg-amber-500/10'
                : 'border-emerald-300/60 bg-emerald-50 dark:bg-emerald-500/10',
          ]"
        >
          <div
            :class="[
              'shrink-0 mt-0.5 flex items-center justify-center w-8 h-8 rounded-full',
              ticket.arta_metric.breached
                ? 'bg-red-500/15 text-red-700 dark:text-red-300'
                : ticket.arta_metric.warned_at
                  ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                  : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
            ]"
          >
            <ShieldAlert :size="16" aria-hidden="true" />
          </div>
          <div class="flex-1 min-w-0">
            <p
              :class="[
                'text-[11px] tracking-[0.14em] uppercase font-medium',
                ticket.arta_metric.breached
                  ? 'text-red-700 dark:text-red-300'
                  : ticket.arta_metric.warned_at
                    ? 'text-amber-700 dark:text-amber-300'
                    : 'text-emerald-700 dark:text-emerald-300',
              ]"
            >
              {{ t("ticket.detail.arta.compliance") }}
            </p>
            <p class="mt-0.5 text-sm text-foreground">
              {{ t("ticket.detail.arta.due") }}
              <span class="font-medium">{{
                formatDate(ticket.arta_metric.due_date)
              }}</span>
              <span class="mx-1.5 text-muted-foreground">·</span>
              <span class="font-mono-tabular text-foreground">{{
                formatHours(artaRemaining)
              }}</span>
              {{ t("ticket.detail.arta.remaining") }}
            </p>
          </div>
        </section>

        <section
          v-if="
            ticket.status === 'open' &&
            ticket.assignment?.staff?.id === auth.user?.id &&
            auth.isStaff
          "
          class="relative overflow-hidden rounded-xl border border-blue-300/60 bg-blue-50 px-3.5 sm:px-5 py-3 sm:py-4 flex items-start gap-3 dark:border-blue-500/30 dark:bg-blue-500/10"
        >
          <div
            class="shrink-0 mt-0.5 flex items-center justify-center w-8 h-8 rounded-full bg-blue-500/15 text-blue-700 dark:text-blue-300"
          >
            <UserCheck :size="16" aria-hidden="true" />
          </div>
          <div class="flex-1 min-w-0">
            <p
              class="text-[11px] tracking-[0.14em] uppercase font-medium text-blue-700 dark:text-blue-300"
            >
              {{ t("ticket.detail.assigned.title", "Assigned to You") }}
            </p>
            <p class="mt-0.5 text-sm text-foreground">
              {{
                t(
                  "ticket.detail.assigned.description",
                  "This ticket was assigned to you by ",
                )
              }}
              <span class="font-medium">{{
                maskName(
                  ticket.assignment?.assigned_by?.name,
                  ticket.assignment?.assigned_by?.role,
                )
              }}</span>
              {{ t("ticket.detail.assigned.on", " on ") }}
              <span class="font-medium">{{
                formatDate(ticket.assignment?.created_at)
              }}</span
              >.
              {{
                t(
                  "ticket.detail.assigned.action",
                  "Please accept the ticket to start working on it.",
                )
              }}
            </p>
          </div>
        </section>

        <section class="panel">
          <div class="panel-header flex-wrap">
            <h2 class="panel-title text-base font-semibold">
              {{ t("ticket.detail.sections.timeline", "Timeline") }}
            </h2>
          </div>

          <div v-if="actionError" class="mx-4 mt-4 error-strip" role="alert">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ actionError }}</span>
          </div>

          <div class="panel-body">
            <div class="space-y-0">
              <div
                v-for="(activity, index) in timeline"
                :key="activity.id ?? `${activity.action}-${index}`"
                class="flex gap-3"
              >
                <div class="flex flex-col items-center">
                  <span
                    :class="[
                      'flex size-7 items-center justify-center rounded-full transition-colors',
                      timelineColor(activity.action),
                    ]"
                  >
                    <component
                      :is="timelineIcon(activity.action)"
                      :size="14"
                      aria-hidden="true"
                    />
                  </span>
                  <span
                    v-if="index < timeline.length - 1"
                    class="my-1 w-px flex-1 bg-slate-200"
                  />
                </div>
                <div class="min-w-0 flex-1 pb-4">
                  <p class="text-sm font-semibold text-foreground">
                    {{ timelineLabel(activity.action) }}
                  </p>
                  <p class="mt-0.5 text-xs text-muted-foreground">
                    {{
                      maskName(activity.actor?.name, activity.actor?.role) ??
                      t("ticket.detail.timeline.actorSystem")
                    }}
                    · {{ formatDateTime(activity.created_at) }}
                  </p>
                  <p
                    v-if="activity.payload?.note || activity.payload?.reason"
                    class="mt-2 text-sm text-muted-foreground text-pretty"
                  >
                    {{ activity.payload.note || activity.payload.reason }}
                  </p>
                </div>
              </div>

              <EmptyState
                v-if="!timeline.length"
                :title="t('ticket.detail.timeline.noEntries')"
                :description="t('ticket.detail.timeline.noEntriesDesc')"
              >
                <template #icon><Activity :size="22" /></template>
              </EmptyState>
            </div>
          </div>
        </section>

        <section
          v-if="showEvaluation"
          class="panel bg-violet-50 dark:bg-violet-500/10 border-violet-200 dark:border-violet-500/30"
        >
          <div
            class="panel-body flex flex-col sm:flex-row sm:items-center justify-between gap-4"
          >
            <div>
              <h2
                class="text-base font-semibold text-violet-900 dark:text-violet-100"
              >
                {{ t("ticket.detail.evaluation.title") }}
              </h2>
              <p class="mt-1 text-sm text-violet-800 dark:text-violet-200/80">
                You must complete your evaluation before filing a new ticket.
                Please submit your feedback to proceed.
              </p>
            </div>
            <button
              class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 shrink-0"
              @click="
                $router.push({
                  name: 'ticket-evaluate',
                  params: { id: ticket.id }
                })
              "
            >
              Evaluate Ticket <ArrowRight :size="16" />
            </button>
          </div>
        </section>

        <section
          v-if="showStaffEvaluationPanel"
          class="panel border-primary/20"
        >
          <div class="panel-header">
            <h2 class="panel-title text-base font-semibold">
              Client Feedback
            </h2>
            <span class="text-xs text-muted-foreground" v-if="staffEvaluation">
              Submitted: {{ formatDateTime(staffEvaluation.submitted_at) }}
            </span>
          </div>
          <div class="panel-body">
            <div v-if="loadingStaffEvaluation" class="flex justify-center p-4">
              <span
                class="w-5 h-5 border-2 border-primary border-t-transparent rounded-full animate-spin"
              ></span>
            </div>
            <div v-else-if="staffEvaluation" class="space-y-4">
              <div
                v-for="response in staffEvaluation.responses"
                :key="response.id"
                class="border-b border-border last:border-0 pb-3 last:pb-0"
              >
                <p class="text-sm font-medium text-foreground mb-1">
                  {{
                    staffEvaluation.template?.questions?.find(
                      (q) => q.id === response.question_id,
                    )?.question_text || "Unknown Question"
                  }}
                </p>
                <p class="text-sm text-muted-foreground whitespace-pre-wrap">
                  {{
                    Array.isArray(response.answer_parsed)
                      ? response.answer_parsed.join(", ")
                      : response.answer_parsed
                  }}
                </p>
              </div>
            </div>
            <div v-else class="text-sm text-muted-foreground py-4 text-center">
              Failed to load evaluation details.
            </div>
          </div>
        </section>
      </div>

      <aside
        class="panel flex h-[62vh] sm:h-[65vh] md:h-[68vh] lg:h-[calc(100dvh-5.5rem)] min-h-[485px] sm:min-h-[520px] lg:min-h-[36rem] max-h-[585px] sm:max-h-[640px] md:max-h-[700px] lg:max-h-none flex-col overflow-hidden lg:sticky lg:top-2 order-1 lg:order-1 lg:col-span-8 xl:col-span-9"
      >
        <div class="panel-header shrink-0 flex items-center justify-between">
          <h2 class="panel-title text-sm sm:text-base font-semibold">
            {{ t("ticket.detail.discussion") }}
          </h2>
        </div>

        <div
          class="panel-body p-0 flex-1 flex flex-col overflow-hidden min-h-0"
        >
          <TicketDiscussion
            :ticket-id="ticket.id"
            :comments="ticket.comments"
            :attachments="discussionAttachments"
            :is-closed="isDiscussionClosed"
            :closed-message="discussionClosedMessage"
            :is-client="auth.isClient"
            :office-name="ticket.current_office?.name || ''"
            @submit-comment="sendComment"
            @submit-attachment="sendAttachment"
          />
        </div>
      </aside>
    </div>
    <Transition name="modal">
      <div v-if="modal" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel" @click.stop>
          <div class="modal-header">
            <h2 class="modal-title">{{ modalTitle }}</h2>
            <button
              type="button"
              class="rounded p-1 text-muted-foreground hover:bg-muted"
              :aria-label="t('ticket.detail.modal.close')"
              @click="modal = null"
            >
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body space-y-4">
            <div v-if="modal === 'resolve'" class="form-field">
              <label for="resolution-note" class="form-label">{{
                t("ticket.detail.modal.resolutionNote")
              }}</label>
              <textarea
                id="resolution-note"
                v-model.trim="resolutionNote"
                class="textarea"
              />
            </div>

            <div v-else-if="modal === 'cancel'" class="form-field">
              <p class="warning-strip">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ t("ticket.detail.modal.cancellationNote") }}</span>
              </p>
              <label for="cancel-reason" class="form-label">{{
                t("ticket.detail.modal.cancellationReason")
              }}</label>
              <textarea
                id="cancel-reason"
                v-model.trim="cancelReason"
                class="textarea"
              />
              <label
                v-if="!auth.isClient"
                class="flex items-center gap-2 mt-3 text-sm text-muted-foreground cursor-pointer"
              >
                <input
                  v-model="cancelAtClientRequest"
                  type="checkbox"
                  class="rounded border-border"
                />
                {{
                  t(
                    "ticket.detail.modal.atClientRequest",
                    "This cancellation was requested by the client",
                  )
                }}
              </label>
            </div>

            <div v-else-if="modal === 'open'" class="form-field">
              <p class="text-sm text-foreground">
                {{
                  t(
                    "ticket.detail.modal.openConfirm",
                    "Are you sure you want to open this ticket? It will become available for staff assignment.",
                  )
                }}
              </p>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="modal = null">
              {{ t("ticket.detail.modal.cancel") }}
            </button>
            <button
              type="button"
              :class="[
                'btn',
                modal === 'cancel' ? 'btn-danger' : 'btn-primary',
              ]"
              :disabled="modalDisabled || tickets.loading"
              @click="confirmModal"
            >
              {{ t("ticket.detail.modal.confirm") }}
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <TicketTransferDialog
      v-model:open="transferDialogOpen"
      :ticket-id="props.id"
      :current-service-id="ticket?.service?.id ?? null"
      :current-office-id="
        ticket?.current_office?.id ??
        ticket?.current_office_id ??
        ticket?.office_id ??
        null
      "
      @transferred="onTransferred"
    />

    <AssignModal
      :is-open="isAssignModalOpen"
      :ticket-id="props.id"
      :office-id="
        ticket?.current_office?.id ??
        ticket?.current_office_id ??
        ticket?.office_id ??
        null
      "
      :mode="assignMode"
      @close="isAssignModalOpen = false"
      @success="onAssigned"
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
              <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-violet-100 dark:bg-violet-900/30">
                <Star :size="28" class="text-violet-500 dark:text-violet-400" fill="currentColor" />
              </div>

              <h2 id="eval-modal-title" class="text-lg font-semibold text-foreground">
                {{ t('evaluationPrompt.modal.title') }}
              </h2>
              <p class="mt-2 text-sm text-muted-foreground leading-relaxed">
                {{ t('evaluationPrompt.modal.description') }}
              </p>

              <!-- Pending ticket info -->
              <div v-if="ticket" class="mt-4 rounded-lg border border-border bg-muted/30 p-3 text-left">
                <p class="text-sm font-medium text-foreground truncate">{{ ticket.title || 'Untitled Ticket' }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                  <span v-if="ticket.service?.name" class="flex items-center gap-1">
                    <Layers :size="11" class="shrink-0" />
                    {{ ticket.service.name }}
                  </span>
                  <span v-if="ticket.current_office?.name || ticket.office?.name" class="flex items-center gap-1">
                    <Building2 :size="11" class="shrink-0" />
                    {{ ticket.current_office?.name || ticket.office?.name }}
                  </span>
                </div>
              </div>

              <p class="mt-3 text-[11px] text-muted-foreground/70">
                {{ t('evaluationPrompt.complianceNote') }}
              </p>
            </div>

            <div class="px-6 pb-6 flex gap-3">
              <button
                type="button"
                class="btn btn-ghost flex-1"
                @click="showEvalModal = false"
              >
                {{ t('evaluationPrompt.modal.later') }}
              </button>
              <RouterLink
                v-if="ticket"
                :to="`/tickets/${ticket.id}/evaluate`"
                class="btn btn-primary flex-1 inline-flex items-center justify-center gap-1.5"
              >
                <Star :size="14" />
                {{ t('evaluationPrompt.modal.evaluate') }}
              </RouterLink>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import {
  computed,
  h,
  onMounted,
  reactive,
  ref,
  watch,
  onErrorCaptured,
} from "vue";
import { RouterLink, useRouter } from "vue-router";
import {
  Activity,
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  ArrowRightLeft,
  CheckCircle2,
  Download,
  Edit2,
  FileText,
  MessageSquare,
  MoreHorizontal,
  Play,
  PlusCircle,
  RefreshCw,
  Send,
  ShieldAlert,
  Star,
  Ticket,
  UserCheck,
  X,
  XCircle,
  Hash,
  Layers,
  Building2,
} from "lucide-vue-next";
import StatusBadge from "@/components/StatusBadge.vue";
import EmptyState from "@/components/EmptyState.vue";
import TicketDiscussion from "@/components/TicketDiscussion.vue";
import TicketTransferDialog from "@/components/TicketTransferDialog.vue";
import AssignModal from "@/modules/office-admin/components/AssignModal.vue";
import AnimatedTransition from "@/components/animations/AnimatedTransition.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import { useAuthStore } from "@/stores/auth";
import { useEvaluationsStore } from "@/stores/evaluations";
import { useOfficesStore } from "@/stores/offices";
import { useTicketsStore } from "@/stores/tickets";
import { useUiStore } from "@/stores/ui";
import { useRealtime } from "@/composables/useRealtime";
import { useARTACountdown, formatHours } from "@/composables/useARTACountdown";
import { useAttachmentDownload } from "@/composables/useAttachmentDownload";
import { useI18n } from "@/composables/useI18n";
import {
  apiErrorMessage,
  bytes,
  formatDate,
  formatDateTime,
  isClosedTicket,
  roleLabel,
  statusLabel,
} from "@/utils/format";

const props = defineProps({ id: { type: String, required: true } });

const auth = useAuthStore();
const tickets = useTicketsStore();

const maskName = (name, role) => {
  if (!auth.isClient || !name) return name;
  if (role === "system_admin") return "System Administrator";
  const officeName = tickets.current?.current_office?.name || "";
  if (role === "office_admin")
    return officeName ? `${officeName} Administrator` : "Office Administrator";
  if (role === "service_staff")
    return officeName ? `${officeName} Staff` : "Staff";
  return name;
};

const ui = useUiStore();
const offices = useOfficesStore();
const evaluations = useEvaluationsStore();
const realtime = useRealtime();
const { t } = useI18n();
const router = useRouter();

const activeTab = ref("timeline");
const actionError = ref(null);
const modal = ref(null);
const transferDialogOpen = ref(false);
const isAssignModalOpen = ref(false);
const assignMode = ref("assign");
const resolutionNote = ref("");
const cancelReason = ref("");
const cancelAtClientRequest = ref(false);
const evaluationError = ref(null);
const evaluationAnswers = reactive({});
const showEvalModal = ref(false);

const staffEvaluation = ref(null);
const loadingStaffEvaluation = ref(false);

const timelineLabel = (action) => {
  const map = {
    "ticket.created": t("timeline.events.created", "Ticket created"),
    "ticket.updated": t("timeline.events.updated", "Ticket updated"),
    "ticket.status_changed": t(
      "timeline.events.statusChanged",
      "Status changed",
    ),
    "ticket.assigned": t("timeline.events.assigned", "Staff assigned"),
    "ticket.reassigned": t("timeline.events.reassigned", "Ticket reassigned"),
    "ticket.transferred": t(
      "timeline.events.transferred",
      "Ticket transferred",
    ),
    "ticket.evaluation_submitted": t(
      "timeline.events.evaluated",
      "Evaluation submitted",
    ),
    "ticket.accepted": t("timeline.events.accepted", "Assignment accepted"),
    "ticket.cancelled": t("timeline.events.cancelled", "Ticket cancelled"),
    "ticket.opened": t("timeline.events.opened", "Ticket opened"),
    "ticket.resolved": t("timeline.events.resolved", "Ticket resolved"),
    "ticket.commented": t("timeline.events.commented", "Comment added"),
    "ticket.attachments_added": t(
      "timeline.events.attachments",
      "Attachments added",
    ),
  };
  return map[action] || action;
};

const timelineIcon = (action) => {
  const map = {
    "ticket.created": Ticket,
    "ticket.updated": Edit2,
    "ticket.status_changed": RefreshCw,
    "ticket.assigned": UserCheck,
    "ticket.reassigned": UserCheck,
    "ticket.transferred": ArrowRightLeft,
    "ticket.evaluation_submitted": Star,
    "ticket.accepted": CheckCircle2,
    "ticket.cancelled": XCircle,
    "ticket.opened": Ticket,
    "ticket.resolved": CheckCircle2,
    "ticket.commented": MessageSquare,
    "ticket.attachments_added": MessageSquare,
  };
  return map[action] || Activity;
};

const timelineColor = (action) => {
  switch (action) {
    case "ticket.created":
    case "ticket.opened":
      return "text-blue-500 bg-blue-500/10";
    case "ticket.assigned":
    case "ticket.reassigned":
      return "text-purple-500 bg-purple-500/10";
    case "ticket.transferred":
      return "text-orange-500 bg-orange-500/10";
    case "ticket.commented":
    case "ticket.attachments_added":
      return "text-slate-500 bg-slate-500/10";
    case "ticket.resolved":
    case "ticket.accepted":
      return "text-emerald-500 bg-emerald-500/10";
    case "ticket.cancelled":
      return "text-red-500 bg-red-500/10";
    case "ticket.evaluation_submitted":
      return "text-amber-500 bg-amber-500/10";
    default:
      return "bg-muted text-muted-foreground";
  }
};

const tabs = computed(() => [
  { key: "timeline", label: t("ticket.detail.tabs.timeline") },
  { key: "details", label: t("ticket.detail.tabs.details") },
]);

const ticket = computed(() => tickets.current);
const isClosed = computed(() =>
  ticket.value ? isClosedTicket(ticket.value.status) : false,
);

// Separate initial (creation-time) attachments from discussion attachments.
// Initial attachments are those uploaded by the ticket's client within 10 seconds
// of the ticket's creation timestamp.
const initialAttachments = computed(() => {
  if (!ticket.value?.attachments?.length || !ticket.value?.created_at) return [];
  const ticketCreated = new Date(ticket.value.created_at).getTime();
  return ticket.value.attachments.filter(a => {
    const attachCreated = new Date(a.created_at).getTime();
    return Math.abs(attachCreated - ticketCreated) < 10000; // 10s window
  });
});

const initialAttachmentIds = computed(() =>
  new Set(initialAttachments.value.map(a => a.id))
);

const discussionAttachments = computed(() => {
  if (!ticket.value?.attachments?.length) return [];
  return ticket.value.attachments.filter(a => !initialAttachmentIds.value.has(a.id));
});

const { remaining: artaRemaining } = useARTACountdown(
  computed(() => ticket.value?.arta_metric ?? null),
  computed(() => ticket.value?.current_office?.id ?? ticket.value?.office?.id),
  computed(() => ticket.value?.status),
);

const discussionClosedMessage = computed(() => {
  if (!ticket.value) return "";
  // System administrator can always participate, even on closed/cancelled tickets
  if (auth.isSystemAdmin) return "";
  if (isClosedTicket(ticket.value?.status)) {
    if (ticket.value?.status?.includes("cancelled")) {
      return t("discussion.closed.cancelled", "This ticket is cancelled. Discussion is locked.");
    }
    return t("discussion.closed.closed");
  }
  // Office administrator can discuss any non-closed ticket in their office
  if (auth.isOfficeAdmin) return "";
  // Client can always discuss their own ticket (unless closed/cancelled)
  if (auth.isClient) return "";
  if (ticket.value.status === "submitted")
    return t("discussion.closed.submitted");
  if (auth.isStaff && !auth.isOfficeAdmin) {
    if (ticket.value.assignment?.staff?.id !== auth.user?.id)
      return t("discussion.closed.notAssigned");
    if (ticket.value.status === "open")
      return t(
        "discussion.closed.mustAccept",
        "You must accept the ticket before you can participate in the discussion.",
      );
  }
  return "";
});

const isDiscussionClosed = computed(() => !!discussionClosedMessage.value);
const canProcess = computed(() => ticket.value && !isClosed.value);
const canResolve = computed(
  () =>
    canProcess.value &&
    ticket.value?.status === "in_progress" &&
    (ticket.value?.assignment?.staff?.id === auth.user?.id ||
     ((auth.isStaff || auth.isOfficeAdmin) && ticket.value?.current_office_id && auth.user?.offices?.some(o => Number(o.id) === Number(ticket.value.current_office_id)))),
);
const canOpen = computed(() => ticket.value?.status === "submitted");
const canAssign = computed(
  () => ticket.value?.status === "open" && !ticket.value?.assignment?.staff?.id,
);
const canReassign = computed(
  () =>
    ["open", "in_progress"].includes(ticket.value?.status) &&
    !!ticket.value?.assignment?.staff?.id,
);
const canTransfer = computed(
  () => canProcess.value && ticket.value?.status === "submitted",
);
const canClientCancel = computed(() => ticket.value && !isClosed.value);
const showEvaluation = computed(
  () => auth.isClient && ticket.value?.status === "waiting_for_evaluation",
);
const showStaffEvaluationPanel = computed(
  () => !auth.isClient && ticket.value?.evaluation?.id,
);
const timeline = computed(() => {
  const activities = ticket.value?.activities ?? [];
  if (auth.isClient) {
    return activities.filter((a) => !a.action?.startsWith("arta."));
  }
  return activities;
});

// ── Responsive Header Actions ─────────────────────────────────────
const actionsDropdownOpen = ref(false);

function closeActionsDropdown() {
  actionsDropdownOpen.value = false;
}

const vClickOutside = {
  mounted(el, binding) {
    el._clickOutside = (event) => {
      if (!(el === event.target || el.contains(event.target))) {
        binding.value(event);
      }
    };
    document.addEventListener('click', el._clickOutside);
  },
  unmounted(el) {
    document.removeEventListener('click', el._clickOutside);
  },
};

function buttonClass(variant) {
  switch (variant) {
    case 'danger':
      return 'btn-danger';
    case 'warning':
      return 'btn-warning';
    case 'outline':
      return 'btn-outline';
    default:
      return 'btn-primary';
  }
}

function executeDropdownAction(action) {
  actionsDropdownOpen.value = false;
  action.handler();
}

const activeActions = computed(() => {
  if (!ticket.value || isClosed.value) return [];
  const list = [];

  // 1. Open Ticket
  if (canOpen.value && auth.hasPermission('tickets.open')) {
    list.push({
      id: 'open',
      label: t('queue.actions.open'),
      icon: Play,
      variant: 'primary',
      handler: openTicket,
      isPrimary: true,
    });
  }

  // 2. Assign Ticket
  if (canAssign.value && auth.hasPermission('tickets.assign')) {
    list.push({
      id: 'assign',
      label: t('ticket.detail.actions.assign'),
      icon: UserCheck,
      variant: 'primary',
      handler: () => openAssignModal('assign'),
      isPrimary: true,
    });
  }

  // 3. Resolve Ticket
  if (canResolve.value && auth.hasPermission('tickets.resolve')) {
    list.push({
      id: 'resolve',
      label: t('ticket.detail.actions.resolve'),
      icon: CheckCircle2,
      variant: 'primary',
      handler: openResolveModal,
      isPrimary: true,
    });
  }

  // 4. Reassign Ticket
  if (canReassign.value && auth.hasPermission('tickets.assign')) {
    list.push({
      id: 'reassign',
      label: t('ticket.detail.actions.reassign'),
      icon: UserCheck,
      variant: 'outline',
      handler: () => openAssignModal('reassign'),
      isPrimary: !canResolve.value,
    });
  }

  // 5. Transfer Ticket
  if (canTransfer.value && auth.hasPermission('tickets.transfer')) {
    list.push({
      id: 'transfer',
      label: t('ticket.detail.actions.transfer'),
      icon: ArrowRightLeft,
      variant: 'warning',
      handler: () => { transferDialogOpen.value = true; },
      isPrimary: false,
    });
  }

  // 6. Cancel Ticket
  const canCancel =
    (auth.hasPermission('tickets.cancel') || canClientCancel.value) &&
    !['resolved', 'waiting_for_evaluation'].includes(ticket.value?.status);

  if (canCancel) {
    list.push({
      id: 'cancel',
      label: t('ticket.detail.actions.cancel'),
      icon: XCircle,
      variant: 'danger',
      handler: () => { modal.value = 'cancel'; },
      isPrimary: false,
    });
  }

  return list;
});

const primaryAction = computed(() => {
  if (activeActions.value.length === 0) return null;
  return activeActions.value.find((a) => a.isPrimary) || activeActions.value[0];
});

const secondaryActions = computed(() => {
  if (!primaryAction.value) return [];
  return activeActions.value.filter((a) => a.id !== primaryAction.value.id);
});

const desktopSecondaryAction = computed(() => {
  if (activeActions.value.length < 3) return null;
  return (
    activeActions.value.find(
      (a) => a.id !== primaryAction.value?.id && a.variant !== 'danger'
    ) || activeActions.value.find((a) => a.id !== primaryAction.value?.id)
  );
});

const dropdownActions = computed(() => {
  if (activeActions.value.length <= 1) return [];
  return activeActions.value
    .filter((a) => a.id !== primaryAction.value?.id)
    .map((action) => ({
      ...action,
      showOnDesktopDirectly:
        activeActions.value.length === 2 ||
        (activeActions.value.length >= 3 && action.id === desktopSecondaryAction.value?.id),
    }));
});

const hasDropdownActions = computed(() => dropdownActions.value.length > 0);

const dropdownWrapperClass = computed(() => {
  if (dropdownActions.value.length === 0) return 'hidden';
  const allShownDirectlyOnDesktop = dropdownActions.value.every((a) => a.showOnDesktopDirectly);
  if (allShownDirectlyOnDesktop) {
    return 'sm:hidden';
  }
  return 'inline-block';
});

const modalTitle = computed(() => {
  if (modal.value === "resolve") return t("ticket.detail.modal.resolveTitle");
  if (modal.value === "cancel") return t("ticket.detail.modal.cancelTitle");
  if (modal.value === "open")
    return t("ticket.detail.modal.openTitle", "Open Ticket");
  return t("ticket.detail.modal.confirmAction");
});

const renderError = ref(null);
onErrorCaptured((err, instance, info) => {
  renderError.value = err;
  console.error("Caught Vue render error:", err, info);
  return false; // prevent propagation
});

const modalDisabled = computed(() => {
  if (modal.value === "resolve") return resolutionNote.value.length < 10;
  if (modal.value === "cancel") return cancelReason.value.length < 5;
  if (modal.value === "open") return false;
  return true;
});

watch(
  () => props.id,
  async (newId, oldId) => {
    if (oldId) {
      realtime.unsubscribeFromTicket(oldId);
    }
    await loadTicket();
    if (newId) {
      realtime.subscribeToTicketChannel(newId);
    }
  },
);

watch(
  () => ticket.value?.evaluation?.id,
  async (evalId) => {
    if (evalId && !auth.isClient) {
      loadingStaffEvaluation.value = true;
      try {
        staffEvaluation.value = await evaluations.fetchEvaluation(evalId);
      } catch (err) {
        console.error("Failed to load evaluation:", err);
      } finally {
        loadingStaffEvaluation.value = false;
      }
    }
  },
  { immediate: true },
);

onMounted(async () => {
  await loadTicket();
  if (props.id) {
    realtime.subscribeToTicketChannel(props.id);
  }
  if (auth.isStaff || auth.isOfficeAdmin || auth.isSystemAdmin) {
    await offices.fetchOffices();
  }
});

async function loadTicket() {
  actionError.value = null;

  try {
    await tickets.fetchTicket(props.id);
    if (showEvaluation.value) {
      await loadEvaluationTemplate();
      showEvalModal.value = true;
    }
  } catch (err) {
    actionError.value = apiErrorMessage(
      err,
      t("ticket.detail.errors.loadFailed"),
    );
  }
}

async function loadEvaluationTemplate() {
  Object.keys(evaluationAnswers).forEach(
    (key) => delete evaluationAnswers[key],
  );

  try {
    await evaluations.fetchTicketTemplate(props.id);
  } catch {
    // Error is displayed in the evaluation panel.
  }
}

async function run(action, successMessage) {
  actionError.value = null;

  try {
    await action();
    if (successMessage) {
      ui.toastSuccess(successMessage);
    }
    await loadTicket();
    modal.value = null;
    cancelReason.value = "";
    cancelAtClientRequest.value = false;
  } catch (err) {
    const msg = apiErrorMessage(err, t("ticket.detail.errors.actionFailed"));
    actionError.value = msg;
    ui.toastError(msg);
  }
}

function openTicket() {
  modal.value = "open";
}

function openResolveModal() {
  modal.value = "resolve";
}

async function sendComment(body) {
  if (!body) return;
  await run(() => tickets.addComment(props.id, body));
}

async function sendAttachment(files) {
  if (!files || files.length === 0) return;
  await run(() => tickets.addAttachments(props.id, files));
}

function confirmModal() {
  if (modal.value === "resolve") {
    run(() => tickets.resolveTicket(props.id, resolutionNote.value), t("ticket.detail.success.resolve", "Ticket resolved successfully"));
  } else if (modal.value === "cancel") {
    run(() =>
      tickets.cancelTicket(
        props.id,
        cancelReason.value,
        cancelAtClientRequest.value,
      ),
      t("ticket.detail.success.cancel", "Ticket cancelled successfully")
    );
  } else if (modal.value === "open") {
    run(() => tickets.openTicket(props.id), t("ticket.detail.success.open", "Ticket opened successfully"));
  }
}

async function onTransferred() {
  transferDialogOpen.value = false;
  ui.toastSuccess(
    t("ticket.detail.success.transfer", "Ticket transferred successfully"),
  );
  router.push({ name: "dashboard" });
}

function openAssignModal(mode) {
  assignMode.value = mode;
  isAssignModalOpen.value = true;
}

async function onAssigned() {
  isAssignModalOpen.value = false;
  ui.toastSuccess(
    t("ticket.detail.success.assign", "Ticket assigned successfully"),
  );
  await loadTicket();
}

function optionsFor(question) {
  if (question.question_type === "yes_no")
    return [t("common.yes"), t("common.no")];
  if (question.question_type === "likert") {
    return [
      t("ticket.detail.evaluation.likert.stronglyDisagree"),
      t("ticket.detail.evaluation.likert.disagree"),
      t("ticket.detail.evaluation.likert.neutral"),
      t("ticket.detail.evaluation.likert.agree"),
      t("ticket.detail.evaluation.likert.stronglyAgree"),
    ];
  }
  return question.options ?? [];
}

function multiValue(questionId) {
  if (!Array.isArray(evaluationAnswers[questionId])) {
    evaluationAnswers[questionId] = [];
  }
  return evaluationAnswers[questionId];
}

function toggleMulti(questionId, option) {
  const current = multiValue(questionId);
  if (current.includes(option)) {
    evaluationAnswers[questionId] = current.filter((item) => item !== option);
  } else {
    evaluationAnswers[questionId] = [...current, option];
  }
}

async function submitEvaluation() {
  evaluationError.value = null;

  try {
    await evaluations.submitEvaluation(props.id, { ...evaluationAnswers });
    window.location.reload();
  } catch (err) {
    evaluationError.value = apiErrorMessage(
      err,
      t("ticket.detail.evaluation.submitFailed"),
    );
  }
}

const { downloadAttachment: downloadAttachment_ } = useAttachmentDownload();
function downloadAttachment(attachment) {
  if (!attachment?.id) return;
  return downloadAttachment_(props.id, attachment);
}

const InfoRow = (props) =>
  h("div", { class: "rounded-lg border border-border p-3" }, [
    h(
      "p",
      { class: "text-xs font-semibold text-muted-foreground" },
      props.label,
    ),
    h(
      "p",
      { class: "mt-1 text-sm font-semibold text-foreground text-pretty" },
      props.value,
    ),
  ]);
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
