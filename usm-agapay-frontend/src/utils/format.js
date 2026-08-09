import { useI18nStore } from "@/stores/i18n";
import { toBcp47 } from "@/i18n/locale-codes";

/**
 * Resolve the active locale to a BCP-47 tag. Falls back to "en-PH" if
 * the i18n store is not yet available (e.g. outside a component
 * context, or before the Pinia plugin is installed). The mapping itself
 * lives in `@/i18n/locale-codes`.
 */
function activeLocale() {
  try {
    return toBcp47(useI18nStore().locale);
  } catch {
    return toBcp47(null);
  }
}

/**
 * Look up a translation key against the active i18n store with a safe
 * fallback. The label helpers below are imported from contexts where
 * `useI18n()` may not be available (Pinia not yet installed, store
 * module evaluated outside a component), so we resolve `t` defensively
 * and let any failure degrade to the caller-supplied fallback string
 * — which itself defaults to the raw input value.
 *
 * Reading the store on every call (not cached) means a runtime locale
 * switch is reflected immediately on the next render.
 */
function translate(key, fallback) {
  try {
    return useI18nStore().t(key, fallback);
  } catch {
    return fallback;
  }
}

export const OPEN_TICKET_STATUSES = [
  "submitted",
  "waiting_for_assignment",
  "assigned",
  "open",
  "in_progress",
  "pending_client_response",
];

export const CLOSED_TICKET_STATUSES = [
  "resolved",
  "closed",
  "cancelled_by_client",
  "cancelled_by_office",
];

export function titleCase(value) {
  if (!value) return translate("common.none", "None");

  return String(value)
    .replaceAll(".", " ")
    .replaceAll("_", " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
}

export function statusLabel(status) {
  if (!status) return titleCase(status);

  // Use titleCase as fallback for unknown statuses/actions to display a capitalized string instead of "Unknown"
  return translate(`status.${status}`, titleCase(status));
}

export function roleLabel(role) {
  if (!role) return titleCase(role);

  // titleCase fallback (same as statusLabel) so custom role slugs render a
  // capitalized name instead of "Unknown".
  return translate(`role.${role}`, titleCase(role));
}

export function artaLabel(value) {
  if (!value) return titleCase(value);

  return translate(`arta.${value}`, translate("common.unknown", value));
}

export function priorityLabel(value) {
  const key = value ?? "medium";

  return translate(`priority.${key}`, titleCase(key));
}

/**
 * Locale-aware date formatter. Reads the active locale from the i18n
 * store at call time so output follows the user's selected language
 * (en / tl / ceb → en-PH / tl-PH / ceb-PH).
 */
export function formatDate(value, options = {}) {
  if (!value) return "—";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";

  return new Intl.DateTimeFormat(activeLocale(), {
    month: "short",
    day: "numeric",
    year: "numeric",
    ...options,
  }).format(date);
}

export function formatDateTime(value) {
  return formatDate(value, {
    hour: "numeric",
    minute: "2-digit",
  });
}

export function bytes(value) {
  const size = Number(value ?? 0);
  const locale = activeLocale();
  const integerFmt = new Intl.NumberFormat(locale);
  const oneDecimalFmt = new Intl.NumberFormat(locale, {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
  });

  if (size < 1024) {
    return `${integerFmt.format(size)} ${translate("file.sizeB", "B")}`;
  }
  if (size < 1024 * 1024) {
    return `${oneDecimalFmt.format(size / 1024)} ${translate("file.sizeKB", "KB")}`;
  }
  return `${oneDecimalFmt.format(size / (1024 * 1024))} ${translate("file.sizeMB", "MB")}`;
}

export function apiErrorMessage(
  error,
  fallback = "Something went wrong. Please try again.",
) {
  const data = error?.response?.data;

  if (data?.errors) {
    const first = Object.values(data.errors)[0];
    if (Array.isArray(first) && first.length) return first[0];
  }

  return data?.message ?? fallback;
}

export function isOpenTicket(status) {
  return OPEN_TICKET_STATUSES.includes(status);
}

export function isClosedTicket(status) {
  return CLOSED_TICKET_STATUSES.includes(status);
}

export function getAvatarInitials(name, email = "") {
  const target = name || email || "U";
  return target
    .split(/[.\s@_-]+/)
    .filter(Boolean)
    .map((n) => n[0])
    .slice(0, 2)
    .join("")
    .toUpperCase();
}
