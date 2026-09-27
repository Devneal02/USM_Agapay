import { test, expect } from '@playwright/test';

async function setup(page) {
  const state = { items: [], requests: 0 };
  await page.addInitScript(() => {
    localStorage.setItem('agapay_token', 'notification-test');
    localStorage.setItem('agapay_cookie_notice:v1:user:1', 'acknowledged');
  });
  await page.route('**/src/services/echo.js*', route => route.fulfill({ contentType: 'application/javascript', body: `
    const channels = new Map();
    const connectionListeners = new Map();
    const echo = {
      connector: { pusher: { connection: {
        bind: (name, callback) => connectionListeners.set(name, callback),
        unbind: name => connectionListeners.delete(name),
      } } },
      private(name) {
        if (!channels.has(name)) {
          const handlers = new Map();
          const channel = { listen(event, callback) { handlers.set(event, callback); return channel; },
            subscribed(callback) { handlers.set('subscribed', callback); return channel; },
            error(callback) { handlers.set('error', callback); return channel; }, handlers };
          channels.set(name, channel);
        }
        return channels.get(name);
      },
      leave: name => channels.delete(name),
    };
    window.notificationSocket = {
      emit: event => channels.get('users.1')?.handlers.get(event)?.(),
      disconnect: () => connectionListeners.get('state_change')?.({ current: 'disconnected' }),
    };
    export default echo;
  ` }));
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: { id: 1, role: 'client', name: 'Recipient', permissions: ['notifications.view'], offices: [] } });
    if (path === '/api/notifications') {
      state.requests++;
      return route.fulfill({ json: { data: state.items, total: state.items.length, last_page: 1 } });
    }
    return route.fulfill({ json: { data: [] } });
  });
  await page.goto('/no-access');
  await expect(page.getByRole('banner').getByRole('button', { name: 'Notifications', exact: true })).toBeVisible();
  await page.evaluate(() => window.notificationSocket.emit('subscribed'));
  return state;
}

function notification(id) {
  return { id, type: 'ticket.new_message', ticket_id: `ticket-${id}`, read_at: null,
    data: { title: 'New reply', message: 'Your ticket has a reply' }, created_at: new Date().toISOString() };
}

test('a notification event updates the navbar badge without opening the bell', async ({ page }) => {
  const state = await setup(page);
  state.items = [notification('first')];
  await page.evaluate(() => window.notificationSocket.emit('.NotificationSent'));
  await expect(page.getByRole('button', { name: 'Notifications, 1 unread', exact: true })).toBeVisible();
});

test('reconnecting catches missed notifications and opening the bell refreshes it', async ({ page }) => {
  const state = await setup(page);
  await page.evaluate(() => window.notificationSocket.disconnect());
  state.items = [notification('first'), notification('second')];
  await page.evaluate(() => window.notificationSocket.emit('subscribed'));
  await expect(page.getByRole('button', { name: 'Notifications, 2 unread', exact: true })).toBeVisible();
  state.items = [notification('third'), ...state.items];
  await page.getByRole('button', { name: 'Notifications, 2 unread', exact: true }).click();
  await expect(page.getByRole('button', { name: 'Notifications, 3 unread', exact: true })).toBeVisible();
  await expect(page.getByRole('dialog', { name: 'Notifications', exact: true }).locator('li')).toHaveCount(3);
});

test('disconnection starts notification polling without a private-channel error', async ({ page }) => {
  await page.clock.install();
  const state = await setup(page);
  await page.evaluate(() => window.notificationSocket.disconnect());
  state.items = [notification('missed')];
  await page.clock.fastForward(30_100);
  await expect(page.getByRole('button', { name: 'Notifications, 1 unread', exact: true })).toBeVisible();
});

test('a late notification response cannot overwrite a newer badge count', async ({ page }) => {
  await setup(page);
  let releaseOld;
  let captured;
  const oldCaptured = new Promise(resolve => { captured = resolve; });
  const oldReady = new Promise(resolve => { releaseOld = resolve; });
  let requests = 0;
  await page.route('**/api/notifications?*', async route => {
    const old = ++requests === 1;
    if (old) { captured(); await oldReady; }
    await route.fulfill({ json: { data: old ? [] : [notification('new')], last_page: 1 } });
  });
  try {
    await page.evaluate(async () => {
      const store = (await import('/src/stores/notifications.js')).useNotificationsStore();
      window.oldNotificationRequest = store.fetchNotifications();
    });
    await oldCaptured;
    await page.evaluate(async () => (await import('/src/stores/notifications.js')).useNotificationsStore().fetchNotifications());
    releaseOld();
    await page.evaluate(() => window.oldNotificationRequest);
    await expect(page.getByRole('button', { name: 'Notifications, 1 unread', exact: true })).toBeVisible();
  } finally { releaseOld(); }
});
