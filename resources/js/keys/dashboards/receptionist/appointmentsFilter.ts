import { useReceptionistDashboardAppointmentsFilter } from '@/composables/dashboards/receptionist/useReceptionistDashboardAppointmentsFilter';
import type { InjectionKey } from 'vue';

export type ReceptionistDashboardAppointmentsFilterContext = ReturnType<typeof useReceptionistDashboardAppointmentsFilter>;

export const ReceptionistDashboardAppointmentsFilterKey: InjectionKey<ReceptionistDashboardAppointmentsFilterContext> = Symbol('ReceptionistDashboardAppointmentsFilter');