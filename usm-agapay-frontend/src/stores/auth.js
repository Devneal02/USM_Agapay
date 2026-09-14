/**
 * stores/auth.js
 *
 * Pinia store — authentication state.
 * Handles Google OAuth token exchange, logout, and hydrating the user
 * from /api/auth/me.
 *
 * State shape:
 *   user          — raw user object from the API (null when unauthenticated)
 *   token         — Sanctum personal access token (stored in localStorage)
 *   loading       — async operation in progress
 *   error         — last error message (string | null)
 *   warning       — account has a 'warning' status (logged in but flagged)
 *   impersonator  — the system admin who started impersonation (null when
 *                   viewing your own account)
 *
 * While impersonating, the admin's original token is kept in
 * `agapay_admin_token` so the session can be restored on stop.
 *
 * Role values come directly from the API:
 *   client | service_staff | office_admin | system_admin
 */

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';
import { normalizeProfile } from '@/modules/presentation/profiles';
import { getFirstAccessibleRoute } from '@/config/navigation';
import { useFeaturesStore } from '@/stores/features';
import { featureKeyForPermission } from '@/config/features';

function readImpersonator() {
    try {
        return JSON.parse(localStorage.getItem('agapay_impersonator') ?? 'null');
    } catch {
        return null;
    }
}

export const useAuthStore = defineStore('auth', () => {
    // ── State ────────────────────────────────────────────────────
    const user    = ref(null);
    const token   = ref(localStorage.getItem('agapay_token') ?? null);
    const loading = ref(false);
    const error   = ref(null);
    const warning = ref(false);
    const impersonator = ref(readImpersonator());

    // ── Getters ──────────────────────────────────────────────────
    const isAuthenticated = computed(() => !!token.value);

    const isImpersonating = computed(() => !!impersonator.value);

    const role = computed(() => user.value?.role ?? null);

    const isSystemAdmin = computed(() => role.value === 'system_admin');
    const isOfficeAdmin = computed(() => role.value === 'office_admin');
    const isAdmin  = computed(() => isSystemAdmin.value || isOfficeAdmin.value);
    const isStaff  = computed(() => role.value === 'service_staff');
    const isClient = computed(() => role.value === 'client');

    // Presentation Profile (CLIENT | STAFF | OFFICE | SYSTEM) — frontend
    // composition metadata only. Permissions still authorize actions.
    const presentationProfile = computed(() =>
        normalizeProfile(user.value?.presentation_profile),
    );

    const fullName = computed(() => user.value?.name?.trim() ?? '');
    const permissions = computed(() => user.value?.permissions ?? []);

    // ── Actions ──────────────────────────────────────────────────

    /**
     * POST /api/auth/login
     *
     * Authenticates via standard email and password.
     */
    async function loginWithEmail(email, password) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.post('/auth/login', { email, password });
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            await resetConsentGate();
            return data;
        } catch (err) {
            const status = err.response?.status;
            if (status === 401) {
                error.value = 'Invalid email or password.';
            } else if (status === 403) {
                error.value = err.response?.data?.message ?? 'Account access denied.';
            } else {
                error.value = err.response?.data?.message ?? 'Sign-in failed. Please try again.';
            }
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/auth/token
     *
     * Called by OAuthCallbackView after Google redirects back with ?code=.
     * Exchanges the one-time oauth_code for a Sanctum bearer token.
     *
     * @param {string} code - 64-char one-time code from the OAuth callback URL
     */
    async function loginWithGoogle(code) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.post('/auth/token', { code });
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            await resetConsentGate();
            return data;
        } catch (err) {
            const status = err.response?.status;
            if (status === 410) {
                error.value = 'Sign-in session expired. Please try again.';
            } else if (status === 403) {
                error.value = err.response?.data?.message ?? 'Account access denied.';
            } else {
                error.value = err.response?.data?.message ?? 'Sign-in failed. Please try again.';
            }
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/admin/login
     *
     * Authenticates the System Administrator via the dedicated non-Google
     * endpoint. Restricted to the `system_admin` Spatie role server-side;
     * on success the user flows through the exact same Sanctum token +
     * presentation-profile pipeline as every other login path.
     */
    async function adminLogin(email, password) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.post('/admin/login', { email, password });
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            await resetConsentGate();
            return data;
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Administrator sign-in failed. Please try again.';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/auth/demo
     *
     * Local/testing-only QA login. Creates seeded demo users and returns
     * a normal Sanctum bearer token for the selected role.
     */
    async function loginWithDemo(roleName) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.post('/auth/demo', { role: roleName });
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            await resetConsentGate();
            return data;
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Demo sign-in failed. Please try again.';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/auth/logout
     *
     * Revokes the current Sanctum token server-side and clears local state.
     */
    async function logout() {
        loading.value = true;
        try {
            await api.post('/auth/logout');
        } catch {
            // swallow — clear local state regardless
        } finally {
            await resetConsentGate();
            _clearToken();
            user.value    = null;
            warning.value = false;
            loading.value = false;
        }
    }

    /**
     * POST /api/admin/users/{userId}/impersonate
     *
     * Starts impersonating the given user. Saves the admin's current token
     * so the session can be restored on stop, then swaps in the new token.
     */
    async function startImpersonation(userId) {
        loading.value = true;
        error.value   = null;
        try {
            localStorage.setItem('agapay_admin_token', token.value);
            const { data } = await api.post(`/admin/users/${userId}/impersonate`);
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            impersonator.value = data.impersonator ?? null;
            localStorage.setItem('agapay_impersonator', JSON.stringify(impersonator.value));
            await resetConsentGate();
            return data;
        } catch (err) {
            localStorage.removeItem('agapay_admin_token');
            error.value = err.response?.data?.message ?? 'Could not impersonate that user.';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/auth/impersonation/stop
     *
     * Ends impersonation, restores the admin's original token, and
     * re-hydrates the admin profile.
     */
    async function stopImpersonation() {
        loading.value = true;
        try {
            await api.post('/auth/impersonation/stop');
        } catch {
            // swallow — restore local session regardless
        } finally {
            const adminToken = localStorage.getItem('agapay_admin_token');
            localStorage.removeItem('agapay_admin_token');
            localStorage.removeItem('agapay_impersonator');
            impersonator.value = null;

            if (adminToken) {
                _setToken(adminToken);
                await fetchMe();
            } else {
                _clearToken();
                user.value    = null;
                warning.value = false;
            }
            await resetConsentGate();
            loading.value = false;
        }
    }

    /**
     * GET /api/auth/me
     *
     * Hydrate user on page refresh when a token exists in localStorage.
     */
    async function fetchMe() {
        if (!token.value) return;
        loading.value = true;
        try {
            const { data, headers } = await api.get('/auth/me');
            user.value    = data;
            warning.value = !!headers['x-account-warning'] || data.warning;
        } catch {
            _clearToken();
            user.value    = null;
            warning.value = false;
        } finally {
            loading.value = false;
        }
    }

    /**
     * PUT /api/auth/me
     *
     * Updates the authenticated user's profile information.
     */
    async function updateProfile(payload) {
        loading.value = true;
        try {
            const { data } = await api.put('/auth/me', payload);
            user.value = data;
            return data;
        } finally {
            loading.value = false;
        }
    }

    /**
     * POST /api/auth/me/avatar
     *
     * Uploads a new avatar image.
     */
    async function updateAvatar(file) {
        loading.value = true;
        try {
            const formData = new FormData();
            formData.append('avatar', file);
            
            await api.post('/auth/me/avatar', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            });

            // Re-fetch profile so the avatar_url is fully resolved by the
            // server (signed URLs, correct host, etc.) and append a
            // cache-busting timestamp so the browser doesn't show a stale
            // cached version of the old image.
            await fetchMe();
            if (user.value?.avatar_url) {
                const sep = user.value.avatar_url.includes('?') ? '&' : '?';
                user.value = {
                    ...user.value,
                    avatar_url: `${user.value.avatar_url}${sep}v=${Date.now()}`,
                };
            }
        } finally {
            loading.value = false;
        }
    }

    // ── Helpers ──────────────────────────────────────────────────
    function _setToken(t) {
        token.value = t;
        localStorage.setItem('agapay_token', t);
    }

    function _clearToken() {
        token.value = null;
        localStorage.removeItem('agapay_token');
        localStorage.removeItem('agapay_admin_token');
        localStorage.removeItem('agapay_impersonator');
        impersonator.value = null;
    }

    // Invalidate the router's consent cache whenever the authenticated identity
    // changes (login/logout/impersonation). Otherwise a stale cached "consent
    // not required" result from one user suppresses the gate for the next user.
    async function resetConsentGate() {
        try {
            const { default: router } = await import('@/router');
            router.resetConsentCache?.();
        } catch {
            // best-effort — a lingering cache is only a minor UX delay
        }
    }

    /**
     * Check if user has a permission (local check, no API call).
     * @param {string} permissionName
     * @returns {boolean}
     */
    function hasPermission(permissionName) {
        if (!permissionName) return true;
        return permissions.value.includes(permissionName);
    }

    function safeHome() {
        return getFirstAccessibleRoute({
            role: role.value,
            hasPermission,
            userOffices: user.value?.offices ?? [],
            presentationProfile: user.value?.presentation_profile,
            isFeatureEnabled: (permissionSlug) => {
                if (!permissionSlug) return true;
                const features = useFeaturesStore();
                return features.statusOf(featureKeyForPermission(permissionSlug)) === "active";
            },
        });
    }

    return {
        // state
        user, token, loading, error, warning, impersonator,
        // getters
        isAuthenticated, isImpersonating, role, isSystemAdmin, isOfficeAdmin, isAdmin, isStaff, isClient, fullName, permissions,
        presentationProfile,
        // actions
        loginWithEmail, adminLogin, loginWithGoogle, loginWithDemo, logout, fetchMe, updateProfile, updateAvatar,
        startImpersonation, stopImpersonation,
        // helpers
        hasPermission, safeHome,
    };
});
