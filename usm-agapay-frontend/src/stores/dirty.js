import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useDirtyStore = defineStore('dirty', () => {
  const scheduleDirty = ref(false);

  function setScheduleDirty(val) {
    scheduleDirty.value = !!val;
  }

  return { scheduleDirty, setScheduleDirty };
});
