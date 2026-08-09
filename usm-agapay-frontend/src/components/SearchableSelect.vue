<template>
  <div ref="rootRef" class="relative w-full">
    <!-- Trigger -->
    <button
      ref="triggerRef"
      type="button"
      class="ss-trigger"
      :class="{ 'ss-trigger-open': open }"
      :disabled="disabled"
      :aria-label="ariaLabel"
      :aria-haspopup="'listbox'"
      :aria-expanded="open"
      @click="toggle"
      @keydown="onTriggerKeydown"
    >
      <span class="ss-trigger-label" :class="{ 'ss-placeholder': !selectedLabel }">
        {{ selectedLabel || placeholder }}
      </span>
      <button
        v-if="clearable && selectedLabel && !disabled"
        type="button"
        class="ss-clear"
        :aria-label="clearLabel"
        @click.stop="emit('update:modelValue', null)"
      >
        <X :size="14" aria-hidden="true" />
      </button>
      <ChevronDown
        :size="16"
        class="shrink-0 text-muted-foreground transition-transform duration-150"
        :class="open ? 'rotate-180' : ''"
        aria-hidden="true"
      />
    </button>

    <!-- Dropdown (teleported so it never gets clipped by a scroll/modal ancestor) -->
    <Teleport to="body">
      <template v-if="open">
        <div class="fixed inset-0 z-[59]" aria-hidden="true" @mousedown="close" @touchstart.passive="close" />
        <div
          ref="panelRef"
          class="ss-panel fixed z-[60]"
          :style="panelStyle"
          role="listbox"
          :aria-label="ariaLabel || placeholder"
          :aria-activedescendant="activeOptionId"
          @keydown="onPanelKeydown"
        >
          <!-- Search -->
          <div v-if="showSearch" class="ss-search-wrap">
            <Search :size="14" class="shrink-0 text-muted-foreground" aria-hidden="true" />
            <input
              ref="searchRef"
              v-model.trim="query"
              type="text"
              class="ss-search"
              :placeholder="searchPlaceholder"
              :aria-label="searchPlaceholder"
              autocomplete="off"
              role="searchbox"
            >
          </div>

          <!-- Options -->
          <div ref="listRef" class="ss-list" tabindex="-1">
            <template v-if="groups.length">
              <template v-for="(group, gi) in groups" :key="group.key">
                <div v-if="group.group" class="ss-group-label" role="presentation">{{ group.group }}</div>
                <div
                  v-for="(item, ii) in group.items"
                  :key="item.value"
                  :id="optionId(group, gi, ii)"
                  role="option"
                  :aria-selected="isSelected(item)"
                  :class="['ss-option', { 'ss-option-active': activeIndex === flatIndex(gi, ii), 'ss-option-selected': isSelected(item) }]"
                  @click="select(item)"
                  @mousemove="activeIndex = flatIndex(gi, ii)"
                >
                  <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                  <Check v-if="isSelected(item)" :size="16" class="shrink-0 text-primary" aria-hidden="true" />
                </div>
              </template>
            </template>

            <div v-else class="ss-empty">{{ emptyMessage }}</div>
          </div>
        </div>
      </template>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Check, ChevronDown, Search, X } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: [String, Number, Boolean, null], default: null },
    options: { type: Array, default: () => [] },
    optionValue: { type: String, default: 'value' },
    optionLabel: { type: String, default: 'label' },
    optionGroup: { type: String, default: '' },
    placeholder: { type: String, default: 'Select...' },
    searchable: { type: [Boolean, String], default: 'auto' },
    searchThreshold: { type: Number, default: 8 },
    searchMin: { type: Number, default: 1 },
    searchPlaceholder: { type: String, default: 'Search...' },
    searchKeys: { type: Array, default: () => ['label'] },
    emptyMessage: { type: String, default: 'No options found' },
    clearable: { type: Boolean, default: false },
    clearLabel: { type: String, default: 'Clear selection' },
    disabled: { type: Boolean, default: false },
    ariaLabel: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const rootRef = ref(null);
const triggerRef = ref(null);
const panelRef = ref(null);
const searchRef = ref(null);
const listRef = ref(null);

const open = ref(false);
const query = ref('');
const activeIndex = ref(0);
const panelStyle = ref({});
const uid = `ss-${Math.random().toString(36).slice(2, 9)}`;

const normalized = computed(() =>
    props.options.map((option) => ({
        value: option[props.optionValue],
        label: option[props.optionLabel],
        group: props.optionGroup ? option[props.optionGroup] : '',
    })),
);

const groups = computed(() => {
    const map = new Map();
    for (const item of normalized.value) {
        const key = props.optionGroup ? String(item.group ?? '') : '';
        if (!map.has(key)) map.set(key, []);
        map.get(key).push(item);
    }
    return Array.from(map.entries()).map(([group, items]) => ({ key: group, group, items }));
});

const filteredGroups = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q || props.searchKeys.length === 0) return groups.value;
    return groups.value
        .map((group) => ({
            ...group,
            items: group.items.filter((item) =>
                props.searchKeys.some((key) => {
                    const value = getValue(item, key);
                    return value != null && String(value).toLowerCase().includes(q);
                }),
            ),
        }))
        .filter((group) => group.items.length > 0);
});

const showSearch = computed(() => {
    if (props.searchable === true) return true;
    if (props.searchable === false) return false;
    return normalized.value.length >= props.searchThreshold;
});

const selectedLabel = computed(() => {
    const match = normalized.value.find((item) => isSelected(item));
    return match ? match.label : '';
});

const totalOptions = computed(() =>
    filteredGroups.value.reduce((acc, group) => acc + group.items.length, 0),
);

const activeOptionId = computed(() => {
    const { gi, ii } = resolveIndex(activeIndex.value);
    if (gi === -1 || ii === -1) return undefined;
    return optionId(filteredGroups.value[gi], gi, ii);
});

function getValue(object, path) {
    return path.split('.').reduce((acc, key) => (acc == null ? acc : acc[key]), object);
}

function isSelected(item) {
    return String(props.modelValue) === String(item.value);
}

function flatIndex(gi, ii) {
    let index = 0;
    for (let g = 0; g < gi; g++) index += filteredGroups.value[g].items.length;
    return index + ii;
}

function resolveIndex(index) {
    let remaining = index;
    for (let g = 0; g < filteredGroups.value.length; g++) {
        const len = filteredGroups.value[g].items.length;
        if (remaining < len) return { gi: g, ii: remaining };
        remaining -= len;
    }
    return { gi: -1, ii: -1 };
}

function optionId(group, gi, ii) {
    const item = group?.items?.[ii] ?? filteredGroups.value[gi]?.items?.[ii];
    return item ? `${uid}-opt-${String(item.value).replace(/\W/g, '')}` : undefined;
}

function select(item) {
    emit('update:modelValue', item.value);
    close();
}

function moveActive(delta) {
    if (totalOptions.value === 0) return;
    activeIndex.value = Math.max(0, Math.min(totalOptions.value - 1, activeIndex.value + delta));
    scrollActiveIntoView();
}

function scrollActiveIntoView() {
    nextTick(() => {
        const el = document.getElementById(activeOptionId.value);
        el?.scrollIntoView({ block: 'nearest' });
    });
}

function toggle() {
    if (props.disabled) return;
    if (open.value) close();
    else openPanel();
}

function openPanel() {
    activeIndex.value = 0;
    query.value = '';
    open.value = true;
    positionPanel();
    window.addEventListener('scroll', onWindowScroll, true);
    window.addEventListener('resize', onWindowResize);
    nextTick(() => {
        if (showSearch.value) {
            searchRef.value?.focus();
        } else {
            listRef.value?.focus();
        }
    });
}

function close() {
    if (!open.value) return;
    open.value = false;
    window.removeEventListener('scroll', onWindowScroll, true);
    window.removeEventListener('resize', onWindowResize);
    triggerRef.value?.focus();
}

function positionPanel() {
    nextTick(() => {
        const trigger = triggerRef.value;
        const panel = panelRef.value;
        if (!trigger || !panel) return;
        const rect = trigger.getBoundingClientRect();
        const panelHeight = panel.offsetHeight;
        const gap = 6;
        const viewportW = window.innerWidth;
        const viewportH = window.innerHeight;
        let width = Math.max(rect.width, 220);
        width = Math.min(width, viewportW - 16);
        let left = Math.min(rect.left, viewportW - width - 8);
        left = Math.max(8, left);
        let top = rect.bottom + gap;
        if (top + panelHeight > viewportH - 8 && rect.top - gap - panelHeight > 8) {
            top = rect.top - gap - panelHeight;
        }
        panelStyle.value = { top: `${top}px`, left: `${left}px`, width: `${width}px` };
    });
}

function onWindowScroll() {
    if (open.value) positionPanel();
}

function onWindowResize() {
    if (open.value) positionPanel();
}

function onTriggerKeydown(event) {
    if (props.disabled) return;
    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            if (!open.value) openPanel();
            moveActive(1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            if (!open.value) openPanel();
            moveActive(-1);
            break;
        case 'Enter':
        case ' ':
            event.preventDefault();
            if (open.value) return;
            openPanel();
            break;
        case 'Escape':
            if (open.value) close();
            break;
        case 'Tab':
            close();
            break;
    }
}

function onPanelKeydown(event) {
    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            moveActive(1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            moveActive(-1);
            break;
        case 'Enter':
            event.preventDefault();
            {
                const { gi, ii } = resolveIndex(activeIndex.value);
                const item = filteredGroups.value[gi]?.items[ii];
                if (item) select(item);
            }
            break;
        case 'Escape':
            event.preventDefault();
            close();
            break;
        case 'Tab':
            close();
            break;
    }
}

watch(query, () => {
    activeIndex.value = 0;
});

watch(() => props.options, () => {
    if (open.value) positionPanel();
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onWindowScroll, true);
    window.removeEventListener('resize', onWindowResize);
});
</script>

<style scoped>
.ss-trigger {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
    min-height: 2rem;
    padding: 0.375rem 0.625rem;
    border: 1.5px solid var(--color-border);
    border-radius: 0.375rem;
    font-size: 0.8125rem;
    background: var(--color-input-background);
    color: var(--color-foreground);
    cursor: pointer;
    outline: none;
    transition: border-color 150ms, box-shadow 150ms;
}
.ss-trigger:hover:not(:disabled) {
    border-color: var(--color-primary-500);
}
.ss-trigger:focus-visible {
    border-color: var(--color-primary-500);
    box-shadow: 0 0 0 3px rgb(16 185 129 / 0.14);
}
.ss-trigger:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.ss-trigger-label {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-align: left;
}
.ss-placeholder {
    color: var(--color-muted-foreground);
}
.ss-clear {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    padding: 0.125rem;
    border-radius: 0.25rem;
    color: var(--color-muted-foreground);
    cursor: pointer;
    outline: none;
}
.ss-clear:hover {
    color: var(--color-foreground);
    background: var(--color-muted);
}
.ss-clear:focus-visible {
    box-shadow: 0 0 0 2px var(--color-primary);
}

.ss-panel {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--color-border);
    border-radius: 0.5rem;
    background: var(--color-card);
    color: var(--color-foreground);
    box-shadow: 0 10px 25px -5px rgb(0 0 0 / 0.15), 0 4px 10px -6px rgb(0 0 0 / 0.1);
    overflow: hidden;
}

.ss-search-wrap {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem;
    border-bottom: 1px solid var(--color-border);
    background: var(--color-muted);
}
.ss-search {
    flex: 1 1 auto;
    min-width: 0;
    padding: 0.25rem 0.375rem;
    border: 1px solid var(--color-border);
    border-radius: 0.375rem;
    font-size: 0.8125rem;
    background: var(--color-card);
    color: var(--color-foreground);
    outline: none;
}
.ss-search:focus {
    border-color: var(--color-primary-500);
    box-shadow: 0 0 0 3px rgb(16 185 129 / 0.14);
}

.ss-list {
    max-height: 16rem;
    overflow-y: auto;
    overscroll-behavior: contain;
    outline: none;
    padding: 0.25rem;
}

.ss-group-label {
    padding: 0.375rem 0.625rem;
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--color-muted-foreground);
    background: var(--color-muted);
    border-radius: 0.25rem;
    margin: 0.25rem 0;
}

.ss-option {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.625rem;
    border-radius: 0.375rem;
    font-size: 0.8125rem;
    cursor: pointer;
    color: var(--color-foreground);
}
.ss-option-active {
    background: var(--color-muted);
}
.ss-option-selected {
    font-weight: 600;
    color: var(--color-primary);
    background: rgb(16 185 129 / 0.08);
}
.ss-option-selected.ss-option-active {
    background: rgb(16 185 129 / 0.12);
}

.ss-empty {
    padding: 2rem 1rem;
    text-align: center;
    font-size: 0.8125rem;
    color: var(--color-muted-foreground);
}
</style>
