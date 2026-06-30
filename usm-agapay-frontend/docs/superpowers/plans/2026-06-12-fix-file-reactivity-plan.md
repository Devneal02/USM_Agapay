# Fix Vue 3 Reactivity Crashes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix the File upload crashing issue in Vue by swapping to `shallowRef`.

**Architecture:** We will convert the `files` array to use `shallowRef` to bypass Vue 3's deep reactivity proxy on native `File` objects. The arrays will be manually reassigned when manipulated to trigger reactive UI updates.

**Tech Stack:** Vue 3, Composition API

---

### Task 1: Refactor CreateTicketView.vue Reactivity

**Files:**
- Modify: `src/views/tickets/CreateTicketView.vue`

- [ ] **Step 1: Update Imports and State Declaration**

Modify the imports to include `shallowRef` and update the `files` variable.

```javascript
import { computed, onMounted, reactive, ref, shallowRef, watch } from 'vue';

// ...
const files = shallowRef([]);
```

- [ ] **Step 2: Refactor addFiles Function**

Update the logic so that `files.value` is reassigned completely, rather than pushed into, to trigger the `shallowRef` update.

```javascript
function addFiles(newFiles) {
    const selected = Array.from(newFiles);
    files.value = [...files.value, ...selected];
}
```

- [ ] **Step 3: Refactor removeFile Function**

Update the logic to clone, splice, and reassign.

```javascript
function removeFile(index) {
    const arr = [...files.value];
    arr.splice(index, 1);
    files.value = arr;
}
```

- [ ] **Step 4: Commit**

```bash
git add src/views/tickets/CreateTicketView.vue
git commit -m "fix(ui): use shallowRef for uploaded files to prevent proxy crash"
```
