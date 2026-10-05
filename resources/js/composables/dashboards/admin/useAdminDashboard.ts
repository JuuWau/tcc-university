import { computed, ref } from 'vue';
import axios from 'axios';
import type { AdminDashboard,  DashboardPeriod,} from '@/types/dashboards/admin/dashboard';

export function useAdminDashboard() {
    const dashboard = ref<AdminDashboard | null>(null);

    const period = ref<DashboardPeriod>('month');

    const startDate = ref<string | null>(null);
    const endDate = ref<string | null>(null);

    const loading = ref(false);

    const hasCustomPeriod = computed(() => {
        return period.value === 'custom';
    });

    async function loadDashboard() {
        if (
            period.value === 'custom' &&
            (!startDate.value || !endDate.value)
        ) {
            return;
        }

        loading.value = true;

        try {
            const response = await axios.get(
                '/dashboard/admin/data',
                {
                    params: {
                        period: period.value,
                        start_date: startDate.value,
                        end_date: endDate.value,
                    },
                },
            );

            dashboard.value = response.data.data;
        } finally {
            loading.value = false;
        }
    }

    function changePeriod(
        newPeriod: DashboardPeriod,
        newStartDate: string | null = null,
        newEndDate: string | null = null,
    ) {
        period.value = newPeriod;

        if (newPeriod === 'custom') {
            startDate.value = newStartDate;
            endDate.value = newEndDate;

            return;
        }

        startDate.value = null;
        endDate.value = null;

        loadDashboard();
    }

    function clearPeriod() {
        period.value = 'month';
        startDate.value = null;
        endDate.value = null;

        loadDashboard();
    }

    function refresh() {
        loadDashboard();
    }

    loadDashboard();

    return {
        dashboard,
        period,
        startDate,
        endDate,
        loading,
        hasCustomPeriod,
        loadDashboard,
        changePeriod,
        clearPeriod,
        refresh,
    };
}