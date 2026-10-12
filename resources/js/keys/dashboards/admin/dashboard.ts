import type { InjectionKey } from 'vue';
import { useAdminDashboard } from '@/composables/dashboards/admin/useAdminDashboard';

export type AdminDashboardContext = ReturnType<typeof useAdminDashboard>;

export const AdminDashboardKey: InjectionKey<AdminDashboardContext> =  Symbol('AdminDashboard');