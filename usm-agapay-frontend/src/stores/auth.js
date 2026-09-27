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
import { ref, computed, onScopeDispose } from 'vue';
import api from '@/services/api';
import { normalizeProfile } from '@/modules/presentation/profiles';
import { getFirstAccessibleRoute } from '@/config/navigation';
import { useFeaturesStore } from '@/stores/features';
import { featureKeyForPermission } from '@/config/features';

export const useAuthStore = defineStore('auth', () => {
    // ── State ────────────────────────────────────────────────────
    const user    = ref(null);
    const token   = ref(localStorage.getItem('agapay_token') ?? null);
    const loading = ref(false);
    const error   = ref(null);
    const warning = ref(false);
    const impersonator = ref(null);

    // ── Getters ──────────────────────────────────────────────────
    const isAuthenticated = computed(() => !!token.value);

    const isImpersonating = computed(() => !!token.value && !!user.value && !!impersonator.value);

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
            _clearImpersonation();
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            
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
            _clearImpersonation();
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            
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
            _clearImpersonation();
            _setToken(data.token);
            user.value    = data.user;
            warning.value = !!data.warning;
            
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
        if (loading.value || isImpersonating.value) throw new Error('A session switch is already in progress.');
        loading.value = true;
        error.value = null;
        const adminToken = token.value;
        let issuedToken = null;
        try {
            const { data } = await api.post(`/admin/users/${userId}/impersonate`);
            issuedToken = data.token;
            // Validate using the new bearer token before changing active identity.
            const profile = await api.get('/auth/me', { authToken: issuedToken, skipSessionHandling: true });
            if (String(profile.data.id) !== String(userId) || !profile.data.impersonator) {
                throw new Error('The impersonation session could not be verified.');
            }
            if (token.value !== adminToken || localStorage.getItem('agapay_token') !== adminToken) {
                throw new Error('Your session changed. Please try again.');
            }
            localStorage.setItem('agapay_admin_token', adminToken);
            localStorage.setItem('agapay_impersonator', JSON.stringify(profile.data.impersonator));
            _setToken(issuedToken);
            user.value = profile.data;
            warning.value = !!data.warning;
            impersonator.value = profile.data.impersonator;
            return data;
        } catch (err) {
            if (issuedToken) {
                await api.post('/auth/impersonation/stop', {}, { authToken: issuedToken, skipSessionHandling: true }).catch(() => {});
            }
            error.value = err.response?.data?.message ?? err.message ?? 'Could not impersonate that user.';
            throw err;
        } finally { loading.value = false; }
    }

    /**
     * POST /api/auth/impersonation/stop
     *
     * Ends impersonation, restores the admin's original token, and
     * re-hydrates the admin profile.
     */
    async function stopImpersonation() {
        loading.value = true;
        const adminToken = localStorage.getItem('agapay_admin_token');
        try {
            try {
                await api.post('/auth/impersonation/stop', {}, { skipSessionHandling: true });
            } catch (err) {
                if (![401, 403].includes(err.response?.status)) throw err;
            }
            _clearImpersonation();
            user.value = null;
            if (adminToken) {
                _setToken(adminToken);
                await fetchMe();
            } else {
                _clearToken();
                warning.value = false;
            }
        } finally { loading.value = false; }
    }

    /**
     * GET /api/auth/me
     *
     * Hydrate user on page refresh when a token exists in localStorage.
     */
    async function fetchMe() {
        if (!token.value) return;
        const requestedToken = token.value;
        loading.value = true;
        try {
            const { data, headers } = await api.get('/auth/me');
            if (token.value !== requestedToken) return;
            user.value = data;
            warning.value = !!headers['x-account-warning'] || data.warning;
            impersonator.value = data.impersonator ?? null;
            if (!impersonator.value) _clearImpersonation();
        } catch (err) {
            if (token.value !== requestedToken) return;
            if ([401, 403].includes(err.response?.status)) {
                _clearToken();
                user.value = null;
                warning.value = false;
            } else throw err;
        } finally { loading.value = false; }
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

    function _clearImpersonation() {
        localStorage.removeItem('agapay_admin_token');
        localStorage.removeItem('agapay_impersonator');
        impersonator.value = null;
    }

    function _clearToken() {
        token.value = null;
        localStorage.removeItem('agapay_token');
        localStorage.removeItem('agapay_admin_token');
        localStorage.removeItem('agapay_impersonator');
        impersonator.value = null;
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
        if (!token.value) return '/login';
        const destination = getFirstAccessibleRoute({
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
        return destination === '/login' ? '/no-access' : destination;
    }

    const onSessionEnded = () => { _clearToken(); user.value = null; warning.value = false; };
    window.addEventListener('agapay:session-ended', onSessionEnded);
    onScopeDispose(() => window.removeEventListener('agapay:session-ended', onSessionEnded));

    return {
        // state
        user, token, loading, error, warning, impersonator,
        // getters
        isAuthenticated, isImpersonating, role, isSystemAdmin, isOfficeAdmin, isAdmin, isStaff, isClient, fullName, permissions,
        presentationProfile,
        // actions
        loginWithEmail, loginWithGoogle, loginWithDemo, logout, fetchMe, updateProfile, updateAvatar,
        startImpersonation, stopImpersonation,
        // helpers
        hasPermission, safeHome,
    };
});
