export interface ReceptionistDashboardSummary {
    appointments: number;
    scheduled: number;
    confirmed: number;
    waiting: number;
    completed: number;
}

export interface ReceptionistDashboard {
    summary: ReceptionistDashboardSummary;
}

export interface ReceptionistDashboardAppointment {
    id: number;
    patient: string | null;
    student: string | null;
    clinic: string | null;
    period: string | null;
    scheduled_start_at: string;
    status: string;
}

export interface ReceptionistDashboardAppointmentsPagination {
    data: ReceptionistDashboardAppointment[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
}

export interface ReceptionistDashboardStudent {
    id: number
    student: string
    clinic: string
    period: string | null
    start_time: string
    end_time: string
    status: 'active' | 'canceled' | 'missed' | 'attended'
}

export interface ReceptionistDashboardStudentsFilters {
    page: number
    per_page: number
    search?: string
    clinic_id?: number
    period_id?: number
    status?: string
}