import type { InjectionKey } from 'vue';
import type { useStudentDashboard } from '@/composables/dashboards/student/useStudentDashboard';

export type StudentDashboardContext = ReturnType<typeof useStudentDashboard>;

export const StudentDashboardKey: InjectionKey<StudentDashboardContext> =
    Symbol('StudentDashboard');
