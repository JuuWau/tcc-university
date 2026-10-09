import type { Ref } from 'vue';

export interface ReceptionistDashboardStudentsFilters {
    search: Ref<string>;
    clinicId: Ref<number | null>;
    periodId: Ref<number | null>;
    page: Ref<number>;
    statusFilter: Ref<string>;
}