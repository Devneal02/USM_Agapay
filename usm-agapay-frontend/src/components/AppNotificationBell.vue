<template>
  <div class="relative" v-click-outside="() => (open = false)">
    <button
      type="button"
      class="relative w-8 h-8 flex items-center justify-center rounded-md hover:bg-muted transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
      :aria-label="ariaLabel"
      :aria-expanded="open"
      :aria-haspopup="true"
      @click="toggle"
    >
      <Bell
        :size="16"
        :class="[
          'text-muted-foreground',
          open ? 'text-foreground' : '',
          notifications.hasUnread ? 'bell-shake' : '',
        ]"
      />
      <span
        v-if="notifications.hasUnread"
        :key="notifications.unreadCount"
        class="bell-badge font-mono-tabular"
        aria-live="polite"
      >
        {{ displayCount }}
      </span>
    </button>

    <Transition
      enter-active-class="transition ease-out duration-150"
      enter-from-class="transform opacity-0 scale-95 -translate-y-1"
      enter-to-class="transform opacity-100 scale-100 translate-y-0"
      leave-active-class="transition ease-in duration-100"
      leave-from-class="transform opacity-100 scale-100 translate-y-0"
      leave-to-class="transform opacity-0 scale-95 -translate-y-1"
    >
      <div
        v-if="open"
        role="dialog"
        :aria-label="t('notifications.bell.title')"
        class="absolute right-0 top-10 z-50 w-[min(calc(100vw-1.5rem),320px)] sm:w-[325px] bg-popover border border-border rounded-lg shadow-xl overflow-hidden text-popover-foreground origin-top-right"
      >
        <header class="px-3.5 sm:px-4 py-2 sm:py-2.5 border-b border-border flex items-center justify-between gap-2.5">
          <div class="min-w-0">
            <h2 class="text-xs sm:text-sm font-semibold text-foreground">
              {{ t('notifications.bell.title') }}
            </h2>
          </div>
          <button
            type="button"
            class="text-[11px] sm:text-xs text-muted-foreground hover:text-foreground disabled:opacity-50 disabled:hover:text-muted-foreground transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded px-1.5 py-0.5"
            :disabled="notifications.loading || !notifications.hasUnread"
            @click="handleMarkAllRead"
          >
            {{ t('notifications.bell.markAllRead') }}
          </button>
        </header>

        <div
          v-if="notifications.loading && !notifications.items.length"
          class="px-4 py-6 text-sm text-muted-foreground text-center"
        >
          {{ t('notifications.bell.loading') }}
        </div>

        <div
          v-else-if="!notifications.items.length"
          class="px-3 sm:px-4 py-6 sm:py-7 text-center"
        >
          <Bell :size="18" class="mx-auto text-muted-foreground" />
          <p class="mt-2 text-xs sm:text-sm text-foreground font-medium">{{ t('notifications.bell.empty') }}</p>
          <p class="mt-0.5 text-[11px] sm:text-xs text-muted-foreground">{{ t('notifications.bell.emptyDesc') }}</p>
        </div>

        <ul
          v-else
          class="max-h-[320px] sm:max-h-[380px] overflow-y-auto divide-y divide-border"
        >
          <li
            v-for="notification in previewItems"
            :key="notification.id"
          >
            <button
              type="button"
              class="w-full flex items-start gap-2.5 sm:gap-3 px-3 sm:px-4 py-2.5 sm:py-3 text-left hover:bg-muted/60 transition-colors duration-150 focus-visible:outline-none focus-visible:bg-muted focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary motion-reduce:transition-none"
              @click="onItemClick(notification)"
            >
              <span
                :class="[
                  'mt-0.5 flex size-6 sm:size-7 shrink-0 items-center justify-center rounded-full transition-colors',
                  getNotificationColor(formatNotification(notification).actionKey, !!notification.read_at)
                ]"
                aria-hidden="true"
              >
                <component :is="getNotificationIcon(formatNotification(notification).actionKey)" :size="12" />
              </span>
              <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                  <p
                    :class="[
                      'text-xs sm:text-sm text-pretty line-clamp-1',
                      notification.read_at
                        ? 'text-muted-foreground font-normal'
                        : 'text-foreground font-semibold',
                    ]"
                  >
                    {{ formatNotification(notification).title }}
                  </p>
                </div>
                <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[11px] sm:text-xs text-muted-foreground text-pretty line-clamp-2">
                  <span>{{ formatNotification(notification).message }}</span>
                </div>
                <p class="mt-0.5 sm:mt-1 font-mono-tabular text-[10px] sm:text-[11px] text-muted-foreground">
                  {{ relativeTime(notification.created_at) }}
                </p>
              </div>
              <span
                v-if="!notification.read_at"
                class="mt-1.5 w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-primary shrink-0"
                :aria-label="t('notifications.bell.unreadAria')"
              />
              <span
                v-if="notification.message_count > 1"
                class="mt-1 px-1.5 py-0.5 text-[9px] sm:text-[10px] font-semibold rounded-full bg-muted text-muted-foreground shrink-0"
              >
                {{ notification.message_count }}
              </span>
            </button>
          </li>
        </ul>

        <footer class="px-3 sm:px-4 py-2 border-t border-border bg-muted/40">
          <RouterLink
            to="/notifications"
            class="block w-full text-center text-[11px] sm:text-xs font-medium text-foreground hover:text-primary transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded py-1"
            @click="open = false"
          >
            {{ t('notifications.bell.viewAll') }}
          </RouterLink>
        </footer>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell } from 'lucide-vue-next';
import { useNotificationsStore } from '@/stores/notifications';
import { useAuthStore } from '@/stores/auth';
import { useI18n } from '@/composables/useI18n';
import { useFormat } from '@/composables/useFormat';
import { useNotificationFormat } from '@/composables/useNotificationFormat';

const notifications = useNotificationsStore();
const authStore = useAuthStore();
const { t } = useI18n();
const { formatDate } = useFormat();
const { formatNotification, getNotificationIcon, getNotificationColor } = useNotificationFormat();
const router = useRouter();
const open = ref(false);

const PREVIEW_LIMIT = 8;

const displayCount = computed(() => {
  if (notifications.unreadCount > 9) return '9+';
  return String(notifications.unreadCount);
});

const ariaLabel = computed(() => {
  if (notifications.unreadCount === 0) return t('notifications.bell.ariaClosed');
  return t('notifications.bell.ariaUnread', { count: notifications.unreadCount });
});

const previewItems = computed(() => notifications.items.slice(0, PREVIEW_LIMIT));

function toggle() {
  open.value = !open.value;
  if (open.value) {
    notifications.fetchNotifications();
  }
}

async function onItemClick(notification) {
  // Close the dropdown first so the navigation feels instant.
  open.value = false;
  if (!notification.read_at) {
    try {
      await notifications.markAsRead(notification.id);
    } catch (e) {
      console.warn('Failed to mark notification as read:', e);
    }
  }
  const ticketId = notification.data?.ticket_id;
  if (ticketId) {
    router.push(`/tickets/${ticketId}`);
  } else {
    router.push('/notifications');
  }
}

function handleMarkAllRead() {
  notifications.markAllAsRead();
}

function relativeTime(value) {
  if (!value) return '';
  const then = new Date(value).getTime();
  if (Number.isNaN(then)) return '';
  const diff = Math.max(0, Date.now() - then);
  const sec = Math.floor(diff / 1000);
  if (sec < 45) return t('notifications.time.justNow');
  const min = Math.floor(sec / 60);
  if (min < 60) return t('notifications.time.minutesAgo', { m: min });
  const hr = Math.floor(min / 60);
  if (hr < 24) return t('notifications.time.hoursAgo', { h: hr });
  const day = Math.floor(hr / 24);
  if (day < 7) return t('notifications.time.daysAgo', { d: day });
  return formatDate(value);
}

// Click-outside directive (matches AppLayout pattern)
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

onMounted(() => {
  window.addEventListener('focus', refreshNotifications);
  if (!notifications.items.length) {
    notifications.fetchNotifications();
  }
});

function refreshNotifications() {
  if (authStore.isAuthenticated && authStore.hasPermission('notifications.view')) notifications.fetchNotifications();
}
onUnmounted(() => window.removeEventListener('focus', refreshNotifications));
</script>

<style scoped>
.bell-badge {
  position: absolute;
  top: 0;
  right: 0;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  border-radius: 9999px;
  background: #dc2626; /* red-600 */
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  line-height: 16px;
  text-align: center;
  box-shadow: 0 0 0 2px hsl(var(--color-background, 0 0% 100%));
  animation: badge-pop 220ms cubic-bezier(0.16, 1, 0.3, 1);
}

.bell-shake {
  animation: bell-ring 1.4s ease-in-out 0s 1;
  transform-origin: top center;
}

@keyframes badge-pop {
  0%   { transform: scale(0.4); opacity: 0; }
  60%  { transform: scale(1.15); opacity: 1; }
  100% { transform: scale(1); }
}

@keyframes bell-ring {
  0%, 100%   { transform: rotate(0); }
  10%        { transform: rotate(14deg); }
  20%        { transform: rotate(-12deg); }
  30%        { transform: rotate(10deg); }
  40%        { transform: rotate(-8deg); }
  50%        { transform: rotate(4deg); }
  60%        { transform: rotate(0); }
}

@media (prefers-reduced-motion: reduce) {
  .bell-badge,
  .bell-shake {
    animation: none !important;
  }
}
</style>
