export interface AppointmentsFilters {
    clinic_id: number | null;
    responsible_id: number | null;
    student_id: number | null;
    period_id: number | null;
    search: string;
    status: string | null;
    start_date: string;
    end_date: string;
}
