import { ref } from 'vue';

export function useReceptionistDashboardFilters() {
    const statusFilter = ref<string | null>(null);
    const search = ref('');
    const clinicId = ref<number | null>(null);
    const periodId = ref<number | null>(null);

    function setStatusFilter(status: string | null) {
        statusFilter.value = status;
    }

    function setSearch(value: string) {
        search.value = value;
    }

    function setClinicFilter(clinicIdValue: number | null) {
        clinicId.value = clinicIdValue;
    }

    function setPeriodFilter(periodIdValue: number | null) {
        periodId.value = periodIdValue;
    }

    function clearFilters() {
        search.value = '';
        clinicId.value = null;
        periodId.value = null;
        statusFilter.value = null;
    }

    return {
        statusFilter,
        search,
        clinicId,
        periodId,
        setStatusFilter,
        setSearch,
        setClinicFilter,
        setPeriodFilter,
        clearFilters,
    };
}
