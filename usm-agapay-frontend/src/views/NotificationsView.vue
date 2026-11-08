<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('notifications.page.kicker')"
      :title="t('notifications.page.title')"
      :subtitle="t('notifications.page.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="notifications.loading || !notifications.hasUnread"
          :aria-label="t('notifications.page.markAllRead')"
          :title="t('notifications.page.markAllRead')"
          @click="handleMarkAllRead"
        >
          <CheckCheck :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span class="hidden sm:inline ml-1 sm:ml-1.5">{{ t('notifications.page.markAllRead') }}</span>
        </button>
      </template>
    </AppPageHeader>

    <div v-if="notifications.error" class="error-strip mb-3 sm:mb-4" role="alert">
      <AlertCircle :size="16" aria-hidden="true" />
      <span class="text-xs sm:text-sm">{{ notifications.error }}</span>
    </div>

    <section class="editorial-card overflow-hidden rounded-xl mt-1.5 sm:mt-2">
      <header class="flex items-center justify-between gap-3 px-3.5 sm:px-5 py-3 sm:py-3.5 border-b border-border">
        <div>
          <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-semibold">{{ t('notifications.page.activity') }}</p>
          <h2 class="mt-0.5 text-base sm:text-lg font-semibold text-foreground">{{ t('notifications.page.recentActivity') }}</h2>
        </div>
        <span class="font-mono-tabular text-xs sm:text-sm text-muted-foreground px-2 py-0.5 rounded-full bg-muted/60">
          {{ t('notifications.page.unreadCount', { count: notifications.unreadCount }) }}
        </span>
      </header>

      <div v-if="notifications.loading && !notifications.items.length" class="p-4 sm:p-5 text-xs sm:text-sm text-muted-foreground">
        {{ t('notifications.page.loading') }}
      </div>

      <TransitionGroup
        v-else-if="notifications.items.length"
        tag="ul"
        name="notification"
        class="divide-y divide-border notification-list"
        enter-active-class="notification-enter-active"
        enter-from-class="notification-enter-from"
        enter-to-class="notification-enter-to"
        leave-active-class="notification-leave-active"
        leave-from-class="notification-leave-from"
        leave-to-class="notification-leave-to"
        move-active-class="notification-move-active"
      >
        <li
          v-for="notification in notifications.items"
          :key="notification.id"
          class="flex items-start gap-2.5 sm:gap-3.5 px-3.5 sm:px-5 py-3 sm:py-3.5 notification-item cursor-pointer focus:outline-none focus-visible:bg-muted/60 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary transition-colors hover:bg-muted/30"
          :class="{ 'is-fading': fadingIds.has(notification.id) }"
          :style="swipeStyle(notification.id)"
          tabindex="0"
          role="button"
          :aria-label="t('notifications.page.openTicket')"
          @click="handleItemClick(notification)"
          @keydown.enter.prevent="handleItemClick(notification)"
          @keydown.space.prevent="handleItemClick(notification)"
          @touchstart.passive="onTouchStart($event, notification.id)"
          @touchmove.passive="onTouchMove($event, notification.id)"
          @touchend.passive="onTouchEnd($event, notification.id)"
          @touchcancel.passive="onTouchEnd($event, notification.id)"
        >
            <span
              :class="[
                'mt-0.5 flex size-7 sm:size-8 shrink-0 items-center justify-center rounded-lg transition-colors duration-300',
                getNotificationColor(formatNotification(notification).actionKey, !!notification.read_at)
              ]"
              aria-hidden="true"
            >
              <component :is="getNotificationIcon(formatNotification(notification).actionKey)" :size="15" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-1.5 sm:gap-2">
                <p class="text-xs sm:text-sm font-semibold sm:font-medium text-foreground text-pretty leading-snug">
                  {{ formatNotification(notification).title }}
                </p>
                <span
                  v-if="notification.message_count > 1"
                  class="px-1.5 py-0.2 rounded-full text-[10px] sm:text-[11px] font-semibold bg-primary/10 text-primary shrink-0"
                >
                  {{ notification.message_count }}
                </span>
              </div>
              <div class="mt-0.5 sm:mt-1 flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-muted-foreground text-pretty leading-relaxed">
                <span>{{ formatNotification(notification).message }}</span>
              </div>
              <p class="mt-1 font-mono-tabular text-[11px] sm:text-xs text-muted-foreground/80">
                {{ formatDateTime(notification.created_at) }}
              </p>
            </div>
            <button
              v-if="!notification.read_at"
              type="button"
              class="btn btn-ghost text-[11px] sm:text-xs px-2 sm:px-2.5 py-1 h-auto min-h-0 shrink-0 self-start sm:self-center font-medium text-primary hover:text-primary hover:bg-primary/10 rounded-md"
              @click.stop="handleMarkReadOnly(notification.id)"
            >
              {{ t('notifications.page.read') }}
            </button>

        </li>
      </TransitionGroup>

      <EmptyState
        v-else
        variant="editorial"
        :title="t('notifications.page.empty')"
        :description="t('notifications.page.emptyDesc')"
      >
        <template #icon><Bell :size="20" /></template>
      </EmptyState>
    </section>

    <div ref="sentinelRef" class="flex items-center justify-center py-4 sm:py-6">
      <Loader2 v-if="notifications.loadingMore" :size="16" class="animate-spin text-muted-foreground" aria-hidden="true" />
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import {
    AlertCircle,
    Bell,
    CheckCheck,
    Loader2,
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useNotificationsStore } from '@/stores/notifications';
import { useI18n } from '@/composables/useI18n';
import { useFormat } from '@/composables/useFormat';
import { useNotificationFormat } from '@/composables/useNotificationFormat';

const notifications = useNotificationsStore();
const { t } = useI18n();
const { formatDateTime } = useFormat();
const { formatNotification, getNotificationIcon, getNotificationColor } = useNotificationFormat();
const router = useRouter();

// Track fade-out state for mark-all-read stagger
const fadingIds = ref(new Set());

// Swipe tracking — keyed by notification id
const swipeState = reactive({});
const SWIPE_THRESHOLD = 80; // px

function onTouchStart(event, id) {
    const touch = event.touches[0];
    swipeState[id] = { startX: touch.clientX, startY: touch.clientY, deltaX: 0, swiping: false };
}

function onTouchMove(event, id) {
    const state = swipeState[id];
    if (!state) return;
    const touch = event.touches[0];
    const dx = touch.clientX - state.startX;
    const dy = touch.clientY - state.startY;
    // Only treat as horizontal swipe when horizontal motion dominates
    if (!state.swiping && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) {
        state.swiping = true;
    }
    if (state.swiping) {
        state.deltaX = dx;
    }
}

function onTouchEnd(event, id) {
    const state = swipeState[id];
    if (!state) return;
    if (state.swiping && Math.abs(state.deltaX) >= SWIPE_THRESHOLD) {
        dismissSwiped(id);
    }
    state.deltaX = 0;
    state.swiping = false;
}

function swipeStyle(id) {
    const state = swipeState[id];
    if (!state || !state.swiping || state.deltaX === 0) return undefined;
    const opacity = Math.max(0.2, 1 - Math.abs(state.deltaX) / 200);
    return {
        transform: `translateX(${state.deltaX}px)`,
        opacity: String(opacity),
        transition: 'none',
    };
}

function dismissSwiped(id) {
    const n = notifications.items.find((item) => item.id === id);
    if (!n) return;
    // Animate out via leave class, then mutate store
    fadingIds.value.add(id);
    setTimeout(() => {
        notifications.items.splice(notifications.items.indexOf(n), 1);
        fadingIds.value.delete(id);
        delete swipeState[id];
    }, 250);
    if (!n.read_at) {
        // Mark read silently (don't surface error toast on swipe)
        notifications.markAsRead(id).catch(() => {});
    }
}

import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/utils/format';
const ui = useUiStore();

async function handleMarkAllRead() {
    const unread = notifications.items.filter((n) => !n.read_at);
    if (!unread.length) return;
    
    // Stagger fade-out class on each unread item
    unread.forEach((n, index) => {
        setTimeout(() => {
            fadingIds.value.add(n.id);
            setTimeout(() => fadingIds.value.delete(n.id), 350);
        }, index * 60);
    });
    try {
        await notifications.markAllAsRead();
        ui.toastSuccess(t("notifications.page.toastMarkAll", "All notifications marked as read"));
    } catch (err) {
        ui.toastError(apiErrorMessage(err, "Failed to mark all as read"));
    }
}

function handleItemClick(notification) {
    // Suppress click navigation when a swipe-to-dismiss is in flight;
    // touchend fires dismissSwiped synchronously, but the synthetic click
    // event arrives before the 250ms removal timeout completes.
    if (fadingIds.value.has(notification.id)) return;
    if (!notification.read_at) {
        notifications.markAsRead(notification.id).catch(() => {});
    }
    const ticketId = notification.data?.ticket_id;
    if (ticketId) {
        router.push(`/tickets/${ticketId}`);
    } else {
        router.push('/notifications');
    }
}

function handleMarkReadOnly(id) {
    // Explicit "Read" affordance: mark as read without navigating.
    notifications.markAsRead(id).catch(() => {});
}

const sentinelRef = ref(null);
let observer = null;

onMounted(() => {
    notifications.fetchNotifications();

    observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting && notifications.hasMore && !notifications.loadingMore) {
                notifications.fetchMore();
            }
        },
        { rootMargin: '300px' },
    );

    if (sentinelRef.value) {
        observer.observe(sentinelRef.value);
    }
});

onUnmounted(() => {
    if (observer) observer.disconnect();
});

</script>

<style scoped>
/* TransitionGroup animations */
.notification-enter-active {
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease-out;
}
.notification-enter-from {
    transform: translateX(100%);
    opacity: 0;
}
.notification-enter-to {
    transform: translateX(0);
    opacity: 1;
}
.notification-leave-active {
    transition: transform 0.25s ease-in, opacity 0.25s ease-in;
    position: relative;
}
.notification-leave-from {
    transform: translateX(0);
    opacity: 1;
}
.notification-leave-to {
    transform: translateX(100%);
    opacity: 0;
}
.notification-move-active {
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Staggered fade-out on mark-all-read */
.notification-item.is-fading {
    animation: notif-fade 0.35s ease-out forwards;
}
@keyframes notif-fade {
    0%   { opacity: 1; }
    50%  { opacity: 0.3; }
    100% { opacity: 1; }
}

/* Pulse on unread badge count */
.unread-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.625rem;
    border-radius: 9999px;
    background: rgb(16 185 129 / 0.12);
    color: rgb(6 95 70);
    font-size: 0.75rem;
    font-weight: 600;
    animation: badge-pulse 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}
.dark .unread-badge {
    background: rgb(16 185 129 / 0.2);
    color: rgb(110 231 183);
}
@keyframes badge-pulse {
    0%   { transform: scale(1); }
    35%  { transform: scale(1.18); }
    60%  { transform: scale(0.96); }
    100% { transform: scale(1); }
}

@media (prefers-reduced-motion: reduce) {
    .notification-enter-active,
    .notification-leave-active,
    .notification-move-active,
    .notification-item.is-fading,
    .unread-badge {
        animation: none !important;
        transition: none !important;
    }
}
</style>
