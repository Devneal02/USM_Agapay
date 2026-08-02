/**
 * composables/useAuth.js
 *
 * Convenience composable that wraps the auth Pinia store and router.
 * Use inside components/pages instead of accessing the store directly.
 *
 * Exposes:
 *   user, token, loading, error, warning  - reactive state refs
 *   isAuthenticated, role, isAdmin,
 *   isStaff, isClient, fullName           - computed getters
 *   loginWithGoogle(code)                 - exchange OAuth code for Sanctum token
 *   logout()                              - clears state + redirects to /login
 *   fetchMe()                             - hydrate user from /api/auth/me
 *   requireRole(roles)                    - redirects to /dashboard if unauthorized
 */

import { useAuthStore } from '@/stores/auth';
import { useRouter }    from 'vue-router';
import { storeToRefs }  from 'pinia';

export function useAuth() {
    const store  = useAuthStore();
    const router = useRouter();

    const {
        user, token, loading, error, warning,
        isAuthenticated, role, isAdmin, isStaff, isClient, fullName,
    } = storeToRefs(store);

    /**
     * Exchange the one-time oauth_code (received from the Google callback URL)
     * for a Sanctum bearer token, then navigate to the appropriate dashboard.
     *
     * @param {string} code - 64-char string from ?code= query param
     */
    async function loginWithGoogle(code) {
        const data = await store.loginWithGoogle(code);

        // Route to role-appropriate landing page
        const dest = store.isAdmin ? '/admin'
                   : store.isStaff ? '/tickets'
                   : '/dashboard';

        await router.replace(dest);
        return data;
    }

    async function logout() {
        await store.logout();
        await router.push('/login');
    }

    async function fetchMe() {
        await store.fetchMe();
    }

    /**
     * Guard helper - call from route components that need a specific role.
     * @param {string|string[]} roles  e.g. 'admin' or ['admin', 'staff']
     */
    function requireRole(roles) {
        const allowed = Array.isArray(roles) ? roles : [roles];
        if (!allowed.includes(store.role)) {
            router.replace(store.safeHome());
        }
    }

    return {
        // state
        user, token, loading, error, warning,
        // computed
        isAuthenticated, role, isAdmin, isStaff, isClient, fullName,
        // methods
        loginWithGoogle, logout, fetchMe, requireRole,
    };
}
