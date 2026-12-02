import { computed, ref } from 'vue';
import axios from 'axios';
import type { AdminDashboard, DashboardPeriod } from '@/types/dashboards/admin/dashboard';

export function useAdminDashboard() {
    const dashboard = ref<AdminDashboard | null>(null);

    const period = ref<DashboardPeriod>('month');

    const startDate = ref<string | null>(null);
    const endDate = ref<string | null>(null);
    const appliedFilters = ref({
        period: period.value,
        start_date: startDate.value,
        end_date: endDate.value,
    });

    const loading = ref(false);
    let latestRequest = 0;

    const hasCustomPeriod = computed(() => {
        return period.value === 'custom';
    });

    const canApplyCustomPeriod = computed(() => {
        return Boolean(
            startDate.value &&
            endDate.value &&
            startDate.value <= endDate.value,
        );
    });

    async function loadDashboard() {
        if (hasCustomPeriod.value && !canApplyCustomPeriod.value) {
            return;
        }

        const request = ++latestRequest;
        const params = {
            period: period.value,
            start_date: startDate.value,
            end_date: endDate.value,
        };
        loading.value = true;

        try {
            const { data } = await axios.get<{ data: AdminDashboard }>(
                '/dashboard/admin/data',
                { params },
            );

            if (request === latestRequest) {
                dashboard.value = data.data;
                appliedFilters.value = params;
            }
        } finally {
            if (request === latestRequest) {
                loading.value = false;
            }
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
        appliedFilters,
        loading,
        hasCustomPeriod,
        canApplyCustomPeriod,
        loadDashboard,
        changePeriod,
        clearPeriod,
        refresh,
    };
}
