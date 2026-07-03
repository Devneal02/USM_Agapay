import { ref } from 'vue';
import api from '@/services/api';

export function useExport() {
    const exporting = ref(false);
    const exportError = ref(null);

    async function exportReport(type, params = {}) {
        exporting.value = true;
        exportError.value = null;
        try {
            const response = await api.get(`/reports/performance/export/${type}`, {
                params,
                responseType: type === 'csv' ? 'blob' : 'json',
            });

            if (type === 'csv') {
                const url = URL.createObjectURL(new Blob([response.data]));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `performance-report-${new Date().toISOString().slice(0, 10)}.csv`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            } else {
                const blob = new Blob([JSON.stringify(response.data, null, 2)], { type: 'application/json' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `performance-report-${new Date().toISOString().slice(0, 10)}.json`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            }

            return true;
        } catch (err) {
            exportError.value = err.response?.data?.message || 'Export failed.';
            throw err;
        } finally {
            exporting.value = false;
        }
    }

    return {
        exporting,
        exportError,
        exportReport,
    };
}
