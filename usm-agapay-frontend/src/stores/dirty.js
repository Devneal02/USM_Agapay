import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useDirtyStore = defineStore('dirty', () => {
  const scheduleDirty = ref(false);
  const formDirty = ref(false);

  function setScheduleDirty(val) {
    scheduleDirty.value = !!val;
  }

  function setFormDirty(val) {
    formDirty.value = !!val;
  }

  return { scheduleDirty, setScheduleDirty, formDirty, setFormDirty };
});
