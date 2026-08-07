/**
 * stores/tickets.js
 *
 * Pinia store - ticket list, single ticket, and queue management.
 *
 * State shape:
 *   items       - paginated list of tickets
 *   current     - single ticket being viewed/edited
 *   queue       - staff queue (open/in-progress tickets for a given office)
 *   pagination  - { current_page, last_page, per_page, total }
 *   filters     - active filter values
 *   loading     - boolean
 *   error       - string | null
 */

import { defineStore } from "pinia";
import { ref, reactive } from "vue";
import api from "@/services/api";
import { apiErrorMessage } from "@/utils/format";
import { useUiStore } from "@/stores/ui";

export const useTicketsStore = defineStore("tickets", () => {
  // ── State ────────────────────────────────────────────────────
  const items = ref([]);
  const current = ref(null);
  const queue = ref([]);
  const loading = ref(false);
  const error = ref(null);
  const newCount = ref(0);

  let canCreateCache = null;
  let canCreateCacheAt = 0;
  const CAN_CREATE_TTL = 30_000;

  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
  });

  const filters = reactive({
    status: null,
    office_id: null,
    search: "",
    page: 1,
  });

  // ── Actions ──────────────────────────────────────────────────

  /** GET /api/tickets - fetch paginated list */
  async function fetchTickets(params = {}) {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/tickets", {
        params: { ...filters, ...params },
      });
      items.value = data.data;
      Object.assign(pagination, {
        current_page: data.current_page,
        last_page: data.last_page,
        per_page: data.per_page,
        total: data.total,
      });
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load tickets.");
    } finally {
      loading.value = false;
    }
  }

  /** GET /api/staff/tickets - fetch paginated assigned list */
  async function fetchAssignedTickets(params = {}) {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/staff/tickets", {
        params: { ...filters, ...params },
      });
      items.value = data.data;
      Object.assign(pagination, {
        current_page: data.current_page,
        last_page: data.last_page,
        per_page: data.per_page,
        total: data.total,
      });
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load assigned tickets.");
    } finally {
      loading.value = false;
    }
  }

  /** GET /api/tickets/:id - fetch single ticket with relations */
  async function fetchTicket(id) {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get(`/tickets/${id}`);
      const ticket = data.data ?? data;
      current.value = ticket;
      return ticket;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load ticket.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  /** GET /api/tickets/can-create */
  async function checkCanCreate() {
    if (canCreateCache && Date.now() - canCreateCacheAt < CAN_CREATE_TTL) {
      return canCreateCache;
    }
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/tickets/can-create");
      canCreateCache = data;
      canCreateCacheAt = Date.now();
      return data;
    } catch (err) {
      return {
        allowed: false,
        reason: apiErrorMessage(
          err,
          "Failed to verify ticket creation status.",
        ),
      };
    } finally {
      loading.value = false;
    }
  }

  function clearCanCreateCache() {
    canCreateCache = null;
    canCreateCacheAt = 0;
  }

  async function fetchNewTicketCount() {
    try {
      const { data } = await api.get("/tickets/new-count");
      newCount.value = data.count ?? 0;
    } catch {
      newCount.value = 0;
    }
  }

  async function markTicketsViewed() {
    newCount.value = 0;
    try {
      await api.patch("/tickets/mark-viewed");
    } catch {
      /* non-critical, ignore */
    }
  }

  /** POST /api/tickets
   *
   * Returns the created ticket. The raw Axios response is attached
   * as `ticket.__response` so callers can inspect response headers
   * (e.g. the X-Spam-Warning header emitted by SpamGuard middleware
   * when the duplicate detector fires - see V6 §15).
   */
  async function createTicket(payload) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.post("/tickets", payload);
      const data = response.data;
      const ticket = data.data ?? data;
      ticket.__response = response;
      items.value.unshift(ticket);
      clearCanCreateCache();
      return ticket;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to create ticket.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  /** PUT /api/tickets/:id */
  async function updateTicket(id, payload) {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.put(`/tickets/${id}`, payload);
      const ticket = data.data ?? data;
      // Refresh current if we're viewing it
      if (current.value?.id === id) current.value = ticket;
      // Update in list
      const idx = items.value.findIndex((t) => t.id === id);
      if (idx !== -1) items.value[idx] = ticket;
      return ticket;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to update ticket.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  /** Patch from a realtime push - merge into state without API call */
  function patchTicketFromPush(updatedTicket) {
    if (current.value?.id == updatedTicket.id) {
      current.value = { ...current.value, ...updatedTicket };
    }
    const idx = items.value.findIndex((t) => t.id == updatedTicket.id);
    if (idx !== -1)
      items.value[idx] = { ...items.value[idx], ...updatedTicket };
  }

  function syncTicket(ticket) {
    if (current.value?.id == ticket.id) current.value = ticket;

    const itemIndex = items.value.findIndex((item) => item.id == ticket.id);
    if (itemIndex !== -1) items.value[itemIndex] = ticket;

    const queueIndex = queue.value.findIndex((item) => item.id == ticket.id);
    if (queueIndex !== -1) queue.value[queueIndex] = ticket;
  }

  function patchCommentState(ticketId, commentId, updates) {
    const apply = (ticket) => {
      if (!ticket || !Array.isArray(ticket.comments)) return;
      const comment = ticket.comments.find((c) => c.id == commentId);
      if (comment) Object.assign(comment, updates);
    };
    if (current.value?.id == ticketId) apply(current.value);
    const idx = items.value.findIndex((t) => t.id == ticketId);
    if (idx !== -1) apply(items.value[idx]);
  }

  function removeTicket(id) {
    if (current.value?.id == id) current.value = null;
    items.value = items.value.filter((item) => item.id != id);
    queue.value = queue.value.filter((item) => item.id != id);
  }

  async function actionTicket(id, action, payload = {}) {
    loading.value = true;
    error.value = null;

    try {
      const { data } = await api.post(`/tickets/${id}/${action}`, payload);
      const ticket = data.data ?? data;
      syncTicket(ticket);
      return ticket;
    } catch (err) {
      error.value = apiErrorMessage(err, "Ticket action failed.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function releaseTicket(id, note = null) {
    return actionTicket(id, "release", { note });
  }

  async function openTicket(id, note = null) {
    return actionTicket(id, "open", { note });
  }

  async function acceptTicket(id) {
    return actionTicket(id, "accept");
  }

  async function markInProgress(id, note = null) {
    return actionTicket(id, "in-progress", { note });
  }

  async function requestClientResponse(id, note = null) {
    return actionTicket(id, "pending-client-response", { note });
  }

  async function resolveTicket(id, resolutionNote) {
    return actionTicket(id, "resolve", { resolution_note: resolutionNote });
  }

  async function cancelTicket(id, reason, atClientRequest = false) {
    return actionTicket(id, "cancel", { reason, at_client_request: atClientRequest });
  }

  async function addComment(id, body) {
    return actionTicket(id, "comments", { body });
  }

  async function addAttachments(id, files) {
    const formData = new FormData();
    Array.from(files).forEach((file) => formData.append("files[]", file));

    loading.value = true;
    error.value = null;

    try {
      const { data } = await api.post(`/tickets/${id}/attachments`, formData);
      const ticket = data.data ?? data;
      syncTicket(ticket);
      return ticket;
    } catch (e) {
      error.value = e.response?.data?.message || "Failed to upload attachments";
      throw e;
    } finally {
      loading.value = false;
    }
  }

  async function downloadAttachment(ticketId, attachmentId, originalName) {
    const ui = useUiStore();
    try {
      const { data } = await api.get(
        `/tickets/${ticketId}/attachments/${attachmentId}/download`,
        { responseType: "blob" }
      );
      
      const downloadUrl = window.URL.createObjectURL(new Blob([data]));
      const link = document.createElement("a");
      link.href = downloadUrl;
      link.setAttribute("download", originalName);
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.URL.revokeObjectURL(downloadUrl);
    } catch (e) {
      console.error("Download failed", e);
      const message = await readDownloadErrorMessage(e, originalName);
      ui.toastError(message, 6000);
      throw e;
    }
  }

  async function readDownloadErrorMessage(e, originalName) {
    const data = e?.response?.data;
    if (data instanceof Blob) {
      try {
        const text = await data.text();
        if (text) {
          try {
            const parsed = JSON.parse(text);
            if (parsed?.detail || parsed?.message) {
              return parsed.detail || parsed.message;
            }
          } catch {
            return text.slice(0, 200);
          }
        }
      } catch {
        return `Could not download ${originalName}. Please try again.`;
      }
    }
    if (e?.response?.status === 401) {
      return "Your session has expired. Please sign in again.";
    }
    if (e?.response?.status === 403) {
      return `You do not have permission to download ${originalName}.`;
    }
    if (e?.response?.status === 404) {
      return `Attachment ${originalName} is no longer available.`;
    }
    if (e?.response?.status === 429) {
      return "Too many download requests. Please wait a moment and try again.";
    }
    if (e?.response?.status >= 500) {
      return "The download service is temporarily unavailable. Please try again shortly.";
    }
    if (e?.message && e.message !== "Network Error") {
      return `Could not download ${originalName}. ${e.message}`;
    }
    return `Could not download ${originalName}. Please check your connection and try again.`;
  }

  /** Fetch staff queue for a given office */
  async function fetchQueue(officeId = null) {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/tickets", {
        params: {
          status: "open,in_progress",
          office_id: officeId,
          per_page: 50,
        },
      });
      queue.value = data.data;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load queue.");
    } finally {
      loading.value = false;
    }
  }

  function setFilter(key, value) {
    filters[key] = value;
    filters.page = 1;
  }

  function resetFilters() {
    Object.assign(filters, {
      status: null,
      office_id: null,
      search: "",
      page: 1,
    });
  }

  return {
    // state
    items,
    current,
    queue,
    newCount,
    pagination,
    filters,
    loading,
    error,
    // actions
    fetchTickets,
    fetchTicket,
    fetchAssignedTickets,
    fetchQueue,
    checkCanCreate,
    clearCanCreateCache,
    fetchNewTicketCount,
    markTicketsViewed,
    createTicket,
    updateTicket,
    releaseTicket,
    openTicket,
    acceptTicket,
    markInProgress,
    requestClientResponse,
    resolveTicket,
    cancelTicket,
    addComment,
    addAttachments,
    downloadAttachment,
    patchTicketFromPush,
    patchCommentState,
    setFilter,
    resetFilters,
    removeTicket,
  };
});
