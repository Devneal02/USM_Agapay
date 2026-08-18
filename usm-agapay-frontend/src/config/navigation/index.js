import { coreNavigation, getCoreNavigation, UNIVERSAL_ITEMS } from './core-navigation';
import { adminModules, getVisibleModules } from './admin-modules';

export { coreNavigation, getCoreNavigation, UNIVERSAL_ITEMS, adminModules, getVisibleModules };

/**
 * Resolves the first sidebar route the user can actually open, mirroring the
 * sidebar ordering in AppLayout (core → modules → universal). Used as the
 * post-login / post-redirect destination when the primary page (e.g. the
 * dashboard) is not permitted.
 *
 * @param {object} ctx
 * @param {string} ctx.role        — user role slug (client, service_staff, ...)
 * @param {(perm: string) => boolean} ctx.hasPermission — permission check
 * @param {Array<{id: number|string}>} [ctx.userOffices] — user's offices for dynamic schedule links
 * @param {string} [ctx.presentationProfile] — role presentation profile (custom-role navigation fallback)
 * @returns {string} first accessible route path, or '/login' if none
 */
export function getFirstAccessibleRoute({ role, hasPermission, userOffices = [], presentationProfile }) {
    const activeOfficeId = userOffices.at(-1)?.id ?? null;
    const core = getCoreNavigation(role, presentationProfile).filter(
        (item) => !item.permission || hasPermission(item.permission),
    );
    const modules = getVisibleModules(hasPermission);
    const universal = UNIVERSAL_ITEMS.filter(
        (item) => !item.permission || hasPermission(item.permission),
    );

    for (const item of [...core, ...modules, ...universal]) {
        let to = item.to;
        if (to === 'DYNAMIC_OFFICE_SCHEDULES') {
            to = activeOfficeId
                ? `/office/${activeOfficeId}/schedules`
                : '/office/schedules';
        } else if (to === 'DYNAMIC_OFFICE_STAFF') {
            to = activeOfficeId
                ? `/office/${activeOfficeId}/staff`
                : '/office/staff';
        } else if (to === 'DYNAMIC_OFFICE_SERVICES') {
            to = activeOfficeId
                ? `/office/${activeOfficeId}/services`
                : '/office/services';
        }
        if (!to && item.children?.length) {
            const firstChild = item.children.find(
                (child) => !child.permission || hasPermission(child.permission),
            );
            to = firstChild?.to;
        }
        if (to) return to;
    }

    return '/login';
}
