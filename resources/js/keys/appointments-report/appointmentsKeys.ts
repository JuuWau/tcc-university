import type { useAppointments } from '@/composables/appointments-report/useAppointments';
import type { InjectionKey } from 'vue';

export const AppointmentsKey: InjectionKey<ReturnType<typeof useAppointments>> =
    Symbol('AppointmentsReport');
