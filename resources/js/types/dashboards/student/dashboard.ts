export interface StudentDashboardSummary {
    upcoming_clinic_days: number;
    upcoming_appointments: number;
    patients: number;
    completed_appointments: number;
}

export interface StudentDashboardScheduleClinic {
    name: string | null;
    specialties: string[];
    times: string[];
}

export interface StudentDashboardScheduleAppointment {
    id: number;
    patient: string | null;
    patient_id: number | null;
    clinic: string | null;
    specialty: string | null;
    scheduled_start_at: string;
    status: string;
    can_view_patient: boolean;
}

export interface StudentDashboardScheduleDay {
    date: string;
    appointments_count: number;
    clinics: StudentDashboardScheduleClinic[];
    appointments: StudentDashboardScheduleAppointment[];
}

export interface StudentDashboard {
    summary: StudentDashboardSummary;
    can_view_patients: boolean;
    schedule: StudentDashboardScheduleDay[];
}

export interface StudentDashboardAppointment {
    id: number;
    patient: string | null;
    patient_id: number | null;
    clinic: string | null;
    specialty: string | null;
    scheduled_start_at: string;
    status: string;
    can_view_patient: boolean;
}

export interface StudentDashboardPatient {
    id: number;
    name: string;
    clinic: string | null;
    specialty: string | null;
    appointments_count: number;
    last_appointment_at: string | null;
    next_appointment_at: string | null;
    can_view: boolean;
}

export interface StudentDashboardPaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
