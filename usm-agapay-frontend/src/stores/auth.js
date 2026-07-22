/**
 * stores/auth.js
 *
 * Pinia store — authentication state.
 * Handles Google OAuth token exchange, logout, and hydrating the user
 * from /api/auth/me.
 *
 * State shape:
 *   user        — raw user object from the API (null when unauthenticated)
 *   token       — Sanctum personal access token (stored in localStorage)
 *   loading     — async operation in progress
 *   error       — last error message (string | null)
 *   warning     — account has a 'warning' status (logged in but flagged)
 *
 * Role values come directly from the API:
 *   client | service_staff | office_admin | system_admin
 */

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';

export const useAuthStore = defineStore('auth', () => {
    // ── State ────────────────────────────────────────────────────
    const user    = ref(null);
    const token   = ref(localStorage.getItem('agapay_token') ?? null);
    const loading = ref(false);
    const error   = ref(null);
    const warning = ref(false);

    // ── Getters ──────────────────────────────────────────────────
    const isAuthenticated = computed(() => !!token.value);

    const role = computed(() => user.value?.role ?? null);

    const isSystemAdmin = computed(() => role.value === 'system_admin');
    const isOfficeAdmin = computed(() => role.value === 'office_admin');
    const isAdmin  = computed(() => isSystemAdmin.value || isOfficeAdmin.value);
    const isStaff  = computed(() => role.value === 'service_staff');
    const isClient = computed(() => role.value === 'client');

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
            
            const { data } = await api.post('/auth/me/avatar', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            });
            user.value = data;
            return data;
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

    /**
     * Check if user can perform an action on a resource.
     * Combines local permission check with backend business logic.
     *
     * @param {string} permission - The permission slug (e.g., 'tickets.assign')
     * @param {string|null} resourceType - The resource type (e.g., 'ticket')
     * @param {string|null} resourceId - The resource ID
     * @returns {Promise<{allowed: boolean, reason: string|null, context: object}>}
     */
    async function can(permission, resourceType = null, resourceId = null) {
        // System admin bypasses all checks
        if (isSystemAdmin.value) {
            return { allowed: true, reason: null, context: { bypass: 'system_admin' } };
        }

        // Local permission check first (fast path)
        if (!hasPermission(permission)) {
            return { allowed: false, reason: 'permission_denied', context: {} };
        }

        // If no resource, permission check is sufficient
        if (!resourceType || !resourceId) {
            return { allowed: true, reason: null, context: {} };
        }

        // Call backend for resource-specific business logic check
        try {
            const { data } = await api.post('/authorize', {
                permission,
                resource_type: resourceType,
                resource_id: resourceId,
            });
            return data;
        } catch (err) {
            // If API fails, fall back to permission-only check
            console.warn('Authorization API failed, falling back to permission check:', err);
            return { allowed: true, reason: null, context: { fallback: true } };
        }
    }

    /**
     * Check multiple permissions at once for a resource.
     *
     * @param {string[]} permissions - Permission slugs to check
     * @param {string|null} resourceType - The resource type (e.g., 'ticket')
     * @param {string|null} resourceId - The resource ID
     * @returns {Promise<Record<string, {allowed: boolean, reason: string|null, context: object}>>}
     */
    async function canAny(permissionsList, resourceType = null, resourceId = null) {
        // System admin bypasses all checks
        if (isSystemAdmin.value) {
            const result = {};
            for (const perm of permissionsList) {
                result[perm] = { allowed: true, reason: null, context: { bypass: 'system_admin' } };
            }
            return result;
        }

        // If no resource, check permissions locally
        if (!resourceType || !resourceId) {
            const result = {};
            for (const perm of permissionsList) {
                result[perm] = { allowed: hasPermission(perm), reason: hasPermission(perm) ? null : 'permission_denied', context: {} };
            }
            return result;
        }

        // Call backend for batch check
        try {
            const { data } = await api.post('/authorize/batch', {
                permissions: permissionsList,
                resource_type: resourceType,
                resource_id: resourceId,
            });
            return data;
        } catch (err) {
            console.warn('Authorization batch API failed, falling back to permission check:', err);
            const result = {};
            for (const perm of permissionsList) {
                result[perm] = { allowed: hasPermission(perm), reason: hasPermission(perm) ? null : 'permission_denied', context: { fallback: true } };
            }
            return result;
        }
    }

    function safeHome() {
        return hasPermission('dashboard.view') ? '/dashboard' : '/login';
    }

    return {
        // state
        user, token, loading, error, warning,
        // getters
        isAuthenticated, role, isSystemAdmin, isOfficeAdmin, isAdmin, isStaff, isClient, fullName, permissions,
        // actions
        loginWithEmail, loginWithGoogle, loginWithDemo, logout, fetchMe, updateProfile, updateAvatar,
        // helpers
        hasPermission, can, canAny, safeHome,
    };
});
