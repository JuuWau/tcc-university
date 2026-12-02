export type DashboardPeriod =
    | 'day'
    | 'week'
    | 'month'
    | 'year'
    | 'all'
    | 'custom';

export interface DashboardSummary {
    new_students: number;
    new_patients: number;
    appointments: number;
    employees: number;
}

export interface DashboardComparison {
    new_students: number;
    new_patients: number;
    appointments: number;
    employees: number;
}

export interface DashboardEvolution {
    label: string;
    total: number;
}

export interface DashboardStatus {
    status: string;
    total: number;
}

export interface DashboardClinic {
    clinic: string;
    total: number;
}

export interface AdminDashboard {
    summary: DashboardSummary;
    comparison: DashboardComparison | null;
    appointments_evolution: DashboardEvolution[];
    new_students_evolution: DashboardEvolution[];
    new_patients_evolution: DashboardEvolution[];
    appointments_by_status: DashboardStatus[];
    appointments_by_clinic: DashboardClinic[];
}
