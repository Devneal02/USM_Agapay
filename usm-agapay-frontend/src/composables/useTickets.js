/**
 * composables/useTickets.js
 *
 * Thin composable over the tickets Pinia store.
 * Provides destructured reactive state + actions ready for template use.
 *
 * Typical usage in a page component:
 *   const { items, loading, fetchTickets, setFilter } = useTickets();
 *   onMounted(() => fetchTickets());
 */

import { useTicketsStore } from '@/stores/tickets';
import { storeToRefs }     from 'pinia';

export function useTickets() {
    const store = useTicketsStore();

    const {
        items, current, queue,
        pagination, filters,
        loading, error,
    } = storeToRefs(store);

    return {
        // reactive state
        items, current, queue, pagination, filters, loading, error,
        // actions (already bound to store instance)
        fetchTickets:        store.fetchTickets,
        fetchTicket:         store.fetchTicket,
        createTicket:        store.createTicket,
        updateTicket:        store.updateTicket,
        fetchQueue:          store.fetchQueue,
        patchTicketFromPush: store.patchTicketFromPush,
        setFilter:           store.setFilter,
        resetFilters:        store.resetFilters,
    };
}
