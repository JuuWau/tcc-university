import axios from 'axios';
import { ref } from 'vue';
import type { StudentDashboard } from '@/types/dashboards/student/dashboard';

export function useStudentDashboard() {
    const dashboard = ref<StudentDashboard | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);

    async function loadDashboard() {
        loading.value = true;
        error.value = null;

        try {
            const response = await axios.get<{
                data: StudentDashboard;
            }>('/dashboard/student/data');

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
