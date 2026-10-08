import { ref } from 'vue';

export function useReceptionistDashboardAppointmentsFilter() {
    const statusFilter = ref<string | null>(null);
    const search = ref('');
    const clinicId = ref<number | null>(null);
    const periodId = ref<number | null>(null);
    const page = ref(1);

    function setStatusFilter(status: string | null) {
        statusFilter.value = status;
        page.value = 1;
    }

    function setSearch(value: string) {
        search.value = value;
        page.value = 1;
    }

    function setClinicFilter(clinicIdValue: number | null) {
        clinicId.value = clinicIdValue;
        page.value = 1;
    }

    function setPeriodFilter(periodIdValue: number | null) {
        periodId.value = periodIdValue;
        page.value = 1;
    }

    function clearFilters() {
        search.value = '';
        clinicId.value = null;
        periodId.value = null;
        page.value = 1;
    }

    return {
        statusFilter,
        search,
        clinicId,
        periodId,
        page,
        setStatusFilter,
        setSearch,
        setClinicFilter,
        setPeriodFilter,
        clearFilters,
    };
}