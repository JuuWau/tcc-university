import axios from 'axios';
import { ref } from 'vue';
import type { ProfessorDashboard } from '@/types/dashboards/professor/dashboard';

export function useProfessorDashboard() {
    const dashboard = ref<ProfessorDashboard | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);

    async function loadDashboard() {
        loading.value = true;
        error.value = null;

        try {
            const response = await axios.get<{
                data: ProfessorDashboard;
            }>('/dashboard/professor/data');

            dashboard.value = response.data.data;
        } catch {
            dashboard.value = null;
            error.value =
                'Não foi possível carregar o dashboard. Tente novamente.';
        } finally {
            loading.value = false;
        }
    }

    return {
        dashboard,
        loading,
        error,
        loadDashboard,
    };
}
