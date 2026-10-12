import type { InjectionKey, Ref } from 'vue';
import type { useReceptionistDashboardFilters } from '@/composables/dashboards/receptionist/useReceptionistDashboardFilters';

export type ReceptionistDashboardStudentsFilterContext = ReturnType<typeof useReceptionistDashboardFilters> & {page: Ref<number>; };

export const ReceptionistDashboardStudentsFilterKey: InjectionKey<ReceptionistDashboardStudentsFilterContext> =
    Symbol('ReceptionistDashboardStudentsFilter');