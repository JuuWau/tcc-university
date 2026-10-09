import { ref } from 'vue';

export function useReceptionistDashboardStudentsFilter() {
    const search = ref('');
    const clinicId = ref<number | null>(null);
    const periodId = ref<number | null>(null);
    const page = ref(1);
    const statusFilter = ref('');

    function setStatusFilter(status: string | null) {
        statusFilter.value = status ?? '';
        page.value = 1;
    }

    return {
        search,
        clinicId,
        periodId,
        page,
        statusFilter,
        setStatusFilter,
    };
}