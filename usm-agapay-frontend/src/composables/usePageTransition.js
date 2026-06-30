/**
 * composables/usePageTransition.js
 *
 * Direction-aware <RouterView> transitions.
 *
 *   initial page load  → 'slide-up'    animate-slide-up, slides up into view
 *   forward navigation → 'slide-left'  deeper route, new view enters from right
 *   back navigation    → 'slide-right' shallower route, new view enters from left
 *   /login (and other  → 'none'        no transition
 *    public routes)
 *
 * Public API:
 *   transitionName      Ref<'slide-up' | 'slide-left' | 'slide-right' | 'none'>
 *   transitionClasses   ComputedRef<{ enterActive, leaveActive, enterFrom, leaveTo }>
 *
 * Class map is consumed by <Transition :enter-active-class="..."> in App.vue
 * so the same <Transition> element can render any of the four directions
 * based on the active route.
 */

import { ref, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';

// Routes that should not animate at all (login + auth callbacks + 404).
const NO_TRANSITION_NAMES = new Set([
    'login',
    'auth-callback',
    'auth-error',
    'not-found',
]);

// Class names per transition direction.
// `slide-up` uses the global `animate-slide-up` utility for its enter
// animation; the leave is a no-op since initial loads have no prior view.
const TRANSITION_CLASSES = {
    'slide-left': {
        enterActive: 'slide-left-enter-active',
        leaveActive: 'slide-left-leave-active',
        enterFrom:   'slide-left-enter-from',
        leaveTo:     'slide-left-leave-to',
    },
    'slide-right': {
        enterActive: 'slide-right-enter-active',
        leaveActive: 'slide-right-leave-active',
        enterFrom:   'slide-right-enter-from',
        leaveTo:     'slide-right-leave-to',
    },
    'slide-up': {
        enterActive: 'animate-slide-up',
        leaveActive: '',
        enterFrom:   '',
        leaveTo:     '',
    },
    'none': {
        enterActive: '',
        leaveActive: '',
        enterFrom:   '',
        leaveTo:     '',
    },
};

function depthOf(route) {
    if (!route?.path) return 0;
    return route.path.split('/').filter(Boolean).length;
}

// Module-scoped state so the guard is installed only once per page load
// and the previous-depth ref survives multiple consumers (e.g. HMR).
const previousDepth = ref(0);
const hasNavigated  = ref(false);
let   installed     = false;

export function usePageTransition() {
    const route  = useRoute();
    const router = useRouter();

    if (!installed) {
        installed = true;
        router.beforeEach((to, from) => {
            // Skip the very first navigation: `from` is the START_LOCATION
            // (name === undefined) and represents no real prior page.
            // Letting the initial route animate in with 'slide-up' instead
            // of treating "/" as a 0-depth prior route keeps forward/back
            // direction sane.
            if (from.name !== undefined) {
                previousDepth.value = depthOf(from);
                hasNavigated.value  = true;
            }
        });
    }

    const transitionName = computed(() => {
        if (NO_TRANSITION_NAMES.has(route.name)) return 'none';
        if (!hasNavigated.value)                  return 'slide-up';
        return depthOf(route) >= previousDepth.value
            ? 'slide-left'
            : 'slide-right';
    });

    const transitionClasses = computed(
        () => TRANSITION_CLASSES[transitionName.value] ?? TRANSITION_CLASSES.none,
    );

    return { transitionName, transitionClasses };
}
