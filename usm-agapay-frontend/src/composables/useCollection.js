/**
 * composables/useCollection.js
 *
 * Reusable pattern for large dynamic collections. Progressive enhancement:
 * small collections render in full with no chrome; once a collection grows,
 * a search box appears and the list is disclosed in pages ("Show more")
 * so the page layout stays stable no matter how many records exist.
 *
 * Thresholds (overridable per call site):
 *   - searchThreshold (default 8): show the search box when the source has
 *     at least this many items. Below it the list renders untouched.
 *   - pageSize (default 8): how many items are shown at once. When the
 *     source has no more than pageSize items, no "Show more" is offered.
 *
 * The composable never mutates the source array; callers keep full control
 * of their rendering and selection UI.
 */

import { computed, ref, watch } from 'vue';

function getValue(object, path) {
    return path.split('.').reduce((acc, key) => (acc == null ? acc : acc[key]), object);
}

/**
 * @param {import('vue').MaybeRefOrGetter<Array>} source The items to render.
 * @param {object} [options]
 * @param {number} [options.pageSize=8] Items revealed per batch.
 * @param {number} [options.searchThreshold=8] Show search when source length >= this.
 * @param {boolean|'auto'} [options.searchable='auto'] Force search on/off, or auto by threshold.
 * @param {string[]} [options.searchKeys=[]] Dot-paths to match against the query.
 * @param {number} [options.searchMin=1] Minimum query length for `searchActive`.
 */
export function useCollection(source, options = {}) {
    const {
        pageSize = 8,
        searchThreshold = 8,
        searchable = 'auto',
        searchKeys = [],
        searchMin = 1,
    } = options;

    const query = ref('');
    const visibleCount = ref(pageSize);

    const sourceRef = typeof source === 'function' ? computed(source) : source;

    const showSearch = computed(() => {
        if (searchable === true) return true;
        if (searchable === false) return false;
        if (searchKeys.length === 0) return false;
        return sourceRef.value.length >= searchThreshold;
    });

    const searchActive = computed(() => query.value.trim().length >= searchMin);

    const filtered = computed(() => {
        const q = query.value.trim().toLowerCase();
        if (!q || searchKeys.length === 0) return sourceRef.value;
        return sourceRef.value.filter((item) =>
            searchKeys.some((key) => {
                const value = getValue(item, key);
                return value != null && String(value).toLowerCase().includes(q);
            }),
        );
    });

    const total = computed(() => filtered.value.length);

    const visible = computed(() => filtered.value.slice(0, visibleCount.value));

    const hasMore = computed(() => filtered.value.length > visibleCount.value);

    function showMore() {
        visibleCount.value += pageSize;
    }

    /** Collapse back to the first page (call when external filters change). */
    function reset() {
        visibleCount.value = pageSize;
    }

    watch(query, () => {
        visibleCount.value = pageSize;
    });

    watch(filtered, (list) => {
        if (visibleCount.value > list.length && list.length <= pageSize) {
            visibleCount.value = pageSize;
        }
    });

    return {
        query,
        visibleCount,
        showSearch,
        searchActive,
        filtered,
        total,
        visible,
        hasMore,
        showMore,
        reset,
    };
}
