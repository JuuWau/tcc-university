import { useReceptionistDashboard } from '@/composables/dashboards/receptionist/useReceptionistDashboard';
import type { InjectionKey } from 'vue';

export type ReceptionistDashboardContext = ReturnType<typeof useReceptionistDashboard>;

export const ReceptionistDashboardKey: InjectionKey<ReceptionistDashboardContext> =  Symbol('ReceptionistDashboard');

