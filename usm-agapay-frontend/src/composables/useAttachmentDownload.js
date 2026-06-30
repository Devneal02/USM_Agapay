/**
 * composables/useAttachmentDownload.js
 *
 * Single source of truth for downloading ticket attachments.
 * Resolves a store handle (no more duplicate "secure file" / "attachment"
 * code paths in TicketDiscussion.vue vs TicketDetail.vue).
 */
import { useTicketsStore } from '@/stores/tickets';

export function useAttachmentDownload() {
    const tickets = useTicketsStore();

    function downloadAttachment(ticketId, attachment) {
        if (!ticketId || !attachment?.id) return;
        return tickets.downloadAttachment(ticketId, attachment.id, attachment.original_name);
    }

    return { downloadAttachment };
}
