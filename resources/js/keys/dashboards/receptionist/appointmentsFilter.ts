import type { InjectionKey } from 'vue';
import type { useReceptionistDashboardFilters } from '@/composables/dashboards/receptionist/useReceptionistDashboardFilters';

export type ReceptionistDashboardAppointmentsFilterContext = ReturnType<typeof useReceptionistDashboardFilters> & { page: import('vue').Ref<number>;};

export const ReceptionistDashboardAppointmentsFilterKey: InjectionKey<ReceptionistDashboardAppointmentsFilterContext> = Symbol('ReceptionistDashboardAppointmentsFilter');