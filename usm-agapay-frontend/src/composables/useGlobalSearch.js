import { ref, computed } from 'vue';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';

const isOpen = ref(false);
const query = ref('');
const results = ref({ tickets: [], offices: [], services: [], users: [] });
const loading = ref(false);
let searchTimer = null;

export function useGlobalSearch() {
  const auth = useAuthStore();

  function open() { isOpen.value = true; }
  function close() { isOpen.value = false; query.value = ''; results.value = { tickets: [], offices: [], services: [], users: [] }; }

  function handleKey(e) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
      e.preventDefault();
      isOpen.value ? close() : open();
    }
    if (e.key === 'Escape' && isOpen.value) close();
  }

  async function search() {
    const q = query.value.trim();
    if (q.length < 2) {
      results.value = { tickets: [], offices: [], services: [], users: [] };
      return;
    }
    loading.value = true;
    try {
      const role = auth.user?.role;
      const endpoints = ['/tickets?q=' + encodeURIComponent(q)];
      if (['system_admin', 'office_admin'].includes(role)) {
        endpoints.push('/offices?q=' + encodeURIComponent(q));
        endpoints.push('/users?q=' + encodeURIComponent(q));
      }
      endpoints.push('/services?q=' + encodeURIComponent(q));
      const responses = await Promise.all(endpoints.map((url) => api.get(url).catch(() => ({ data: { data: [] } }))));
      results.value = {
        tickets: responses[0]?.data?.data || [],
        offices: responses[1]?.data?.data || [],
        users: responses[2]?.data?.data || [],
        services: responses[3]?.data?.data || [],
      };
    } finally {
      loading.value = false;
    }
  }

  function onQueryChange() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(search, 200);
  }

  return { isOpen, query, results, loading, open, close, onQueryChange, handleKey };
}
