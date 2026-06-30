# Design Spec: Fixing Vue 3 Reactivity Crashes on File Uploads

## Problem Statement
When users upload documents in `CreateTicketView.vue`, the native `File` objects are appended to a deeply reactive Vue `ref([])`. Vue's reactive Proxy recursively attempts to track the properties of these native file objects, causing an internal `Maximum Call Stack Size Exceeded` error or a hard unmount. This results in the "Attachments" section completely disappearing from the DOM in the browser without submitting the form.

## Approach
We will convert the `files` array from a deep `ref` to a `shallowRef`. 

## Implementation Details

### 1. Change Reactivity Primitive
- In `CreateTicketView.vue`, import `shallowRef` from `vue` instead of `ref`.
- Change `const files = ref([])` to `const files = shallowRef([])`.

### 2. Update Array Mutation Logic
Because `shallowRef` only tracks changes to the variable's `.value` reference (not internal mutations like `.push()` or `.splice()`), we must reassign the array entirely to trigger a UI render.

**Adding Files:**
```javascript
function addFiles(newFiles) {
    const selected = Array.from(newFiles);
    // Replace the reference to trigger reactivity
    files.value = [...files.value, ...selected];
}
```

**Removing Files:**
```javascript
function removeFile(index) {
    const arr = [...files.value];
    arr.splice(index, 1);
    // Replace the reference to trigger reactivity
    files.value = arr;
}
```

## Success Criteria
- Users can drag, drop, paste, or select files via the file picker without the UI crashing or the Attachments pane disappearing.
- Files can be added, and individual files can be removed properly using the `X` button.
- The `canSubmit` computed property accurately reflects the number of files present, turning the Submit button active only when > 0 files exist.
