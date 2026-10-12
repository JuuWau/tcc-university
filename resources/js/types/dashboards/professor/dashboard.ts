export interface ProfessorDashboardSummary {
    clinics_today: number;
    appointments_today: number;
}

export interface ProfessorDashboardAppointment {
    id: number;
    patient: string | null;
    student: string | null;
    scheduled_start_at: string | null;
    scheduled_end_at: string | null;
    status: string;
}

export interface ProfessorDashboardTodaySession {
    id: number;
    clinic_id: number;
    period_id: number;
    date: string | null;
    start_time: string | null;
    end_time: string | null;
    clinic: string | null;
    period: string | null;
    specialties: string[];
    appointments_count: number;
    students_count: number;
    can_open_attendance: boolean;
    appointments: ProfessorDashboardAppointment[];
}

export interface ProfessorDashboardUpcomingSession {
    id: number;
    clinic_id: number;
    period_id: number;
    date: string | null;
    start_time: string | null;
    end_time: string | null;
    clinic: string | null;
    period: string | null;
}

export interface ProfessorDashboard {
    summary: ProfessorDashboardSummary;
    can_open_attendance: boolean;
    today_sessions: ProfessorDashboardTodaySession[];
    upcoming_sessions: ProfessorDashboardUpcomingSession[];
}
