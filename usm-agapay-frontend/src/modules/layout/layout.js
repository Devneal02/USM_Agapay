/**
 * modules/layout/layout.js
 *
 * Shared layout engine for registry-driven pages (dashboard widgets and
 * report modules).
 *
 * Every registry entry carries layout metadata:
 *
 *   cols     {number}  desktop column span out of a 12-column grid (1-12)
 *   rows     {number}  desktop row span (1-4)
 *   priority {number}  ascending sort order — lower renders first
 *
 * The engine:
 *   1. filters entries with the unchanged visibility rules (permissions +
 *      Presentation Profile + business context),
 *   2. merges per-profile layout overrides (`layouts[profileId][entry.id]`)
 *      on top of each entry's defaults so the same widget can size and be
 *      ordered differently per Presentation Profile,
 *   3. sorts them by (possibly overridden) priority — lower renders first,
 *   4. returns the resolved list for the page to render via <RegistryGrid>.
 *
 * Merging before sorting lets a profile reorder widgets to keep the grid
 * balanced (e.g. pairing two half-width cards so no row is left with a
 * hole), which CSS grid auto-placement can never backfill.
 *
 * Nothing here touches CSS: the page applies the resolved `cols` / `rows`
 * as CSS custom properties and RegistryGrid turns them into grid tracks
 * (each cell collapses to full width below the `lg` breakpoint). No fixed
 * heights, arbitrary margins, or grid-auto-flow workarounds.
 */

function clamp(value, min, max) {
  const n = Number(value);
  if (!Number.isFinite(n)) return min;
  return Math.min(Math.max(n, min), max);
}

/**
 * Resolve registry entries into an ordered, profile-merged layout.
 *
 * @param {Array<object>} entries  Registry entries (with permissions,
 *   profiles, context, and cols/rows/priority metadata).
 * @param {{ can: (p: string) => boolean, context: object }} view
 *   The `{ can, context }` bag from usePageContext(). `context.profileId`
 *   carries the user's Presentation Profile id.
 * @param {Record<string, Record<string, object>>} [layouts]
 *   Per-profile overrides keyed by profile id then entry id.
 * @returns {Array<object>} Entries in render order with clamped cols/rows.
 */
export function resolveLayoutEntries(entries, { can, context, layouts = {} }) {
  const profileOverrides = layouts[context.profileId] ?? {};

  const resolved = entries
    .filter((entry) => {
      if (entry.permissions && !entry.permissions.every(can)) return false;
      if (entry.profiles && !entry.profiles.includes(context.profileId)) return false;
      if (entry.context && !entry.context(context)) return false;
      return true;
    })
    .map((entry) => {
      const override = profileOverrides[entry.id] ?? {};
      return {
        ...entry,
        ...override,
        priority: override.priority ?? entry.priority ?? 0,
        cols: clamp(override.cols ?? entry.cols ?? 12, 1, 12),
        rows: clamp(override.rows ?? entry.rows ?? 1, 1, 4),
      };
    })
    .sort((a, b) => (a.priority ?? 0) - (b.priority ?? 0));

  return resolved;
}
