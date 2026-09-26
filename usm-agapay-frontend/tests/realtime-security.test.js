// Run: node --experimental-vm-modules --test tests/realtime-security.test.js
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import vm from 'node:vm';

async function harness(get) {
    const listeners = new Map();
    const left = [];
    const patches = [];
    const requests = [];
    const auth = { token: 'original-session', user: { id: 1 }, fetchMe: async () => {} };
    const tickets = {
        current: { id: 'ticket-1' },
        patchTicketFromPush: (ticket) => patches.push(ticket),
        clearCanCreateCache() {},
        fetchAssignedTickets() {}, fetchQueue() {}, fetchNewTicketCount() {},
    };
    const context = vm.createContext({ setInterval: () => 1, clearInterval() {} });
    const dependencies = {
        vue: { onUnmounted() {} },
        '@/services/echo': { default: {
            private: () => ({ listen: (name, cb) => listeners.set(name, cb), error() {} }),
            leave: (name) => left.push(name),
        } },
        '@/services/api': { default: {
            get: (url) => { requests.push(url); return get(url); },
        } },
        '@/stores/tickets': { useTicketsStore: () => tickets },
        '@/stores/notifications': { useNotificationsStore: () => ({ fetchNotifications() {} }) },
        '@/stores/services': { useServicesStore: () => ({ invalidateAvailableCache() {} }) },
        '@/stores/ui': { useUiStore: () => ({ toastInfo() {} }) },
        '@/stores/auth': { useAuthStore: () => auth },
    };
    const source = await readFile(new URL('../src/composables/useRealtime.js', import.meta.url), 'utf8');
    const module = new vm.SourceTextModule(source, {
        context,
        initializeImportMeta: (meta) => { meta.env = { VITE_REVERB_APP_KEY: 'test' }; },
    });
    await module.link((name) => {
        const exports = dependencies[name];
        assert.ok(exports, `Unexpected dependency: ${name}`);
        return new vm.SyntheticModule(Object.keys(exports), function () {
            for (const [key, value] of Object.entries(exports)) this.setExport(key, value);
        }, { context });
    });
    await module.evaluate();
    const realtime = module.namespace.useRealtime();
    realtime.subscribeToTicketChannel('ticket-1');
    return { realtime, listeners, left, patches, requests, tickets, auth };
}

test('ticket events use authorized API data and ignore supplied websocket data', async () => {
    const trusted = { id: 'ticket-1', title: 'Authorized response', comments: [] };
    const h = await harness(async () => ({ data: { data: trusted } }));
    try {
        await h.listeners.get('.TicketUpdated')({ ticket: { id: 'other-ticket', title: 'Injected' } });
        assert.deepEqual(h.requests, ['/tickets/ticket-1']);
        assert.deepEqual(h.patches, [trusted]);
    } finally { h.realtime.teardown(); }
});

test('revoked access drops the channel and never applies websocket content', async () => {
    const h = await harness(async () => { throw { response: { status: 403 } }; });
    try {
        await h.listeners.get('.TicketStatusChanged')({ ticket: { id: 'ticket-1', description: 'Secret' } });
        assert.deepEqual(h.patches, []);
        assert.deepEqual(h.left, ['tickets.ticket-1']);
        assert.equal(h.tickets.current, null);
    } finally { h.realtime.teardown(); }
});

test('an API response arriving after logout cannot repopulate ticket state', async () => {
    let resolve;
    const h = await harness(() => new Promise((done) => { resolve = done; }));
    const refresh = h.listeners.get('.TicketUpdated')({ refresh: true });
    h.realtime.teardown();
    resolve({ data: { data: { id: 'ticket-1', title: 'Old session' } } });
    await refresh;
    assert.deepEqual(h.patches, []);
});

test('an API response from a previous identity cannot update the new session', async () => {
    let resolve;
    const h = await harness(() => new Promise((done) => { resolve = done; }));
    try {
        const refresh = h.listeners.get('.TicketUpdated')({ refresh: true });
        h.auth.token = 'new-session';
        resolve({ data: { data: { id: 'ticket-1', title: 'Previous identity data' } } });
        await refresh;
        assert.deepEqual(h.patches, []);
    } finally { h.realtime.teardown(); }
});
