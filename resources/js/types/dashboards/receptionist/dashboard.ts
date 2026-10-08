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