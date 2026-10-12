import type { InjectionKey } from 'vue';
import type { useProfessorDashboard } from '@/composables/dashboards/professor/useProfessorDashboard';

export type ProfessorDashboardContext = ReturnType<typeof useProfessorDashboard>;

export const ProfessorDashboardKey: InjectionKey<ProfessorDashboardContext> =
    Symbol('ProfessorDashboard');
