/** Linha da grade de agendas abertas por clínica (OpenClinicSchedules). */
export interface OpenClinicScheduleEnrollmentRow {
    id: number;
    date: string;
    start_time: string;
    end_time: string;
    available_slots: number | null;
    remaining_seats: number | null;
    period_id: number;
    responsible_id?: number;
    period_label: string;
    responsible_name?: string;
    responsible_names: string[];
    allow_student_booking: boolean;
    is_enrolled: boolean;
}

export interface OpenClinicScheduleEnrollmentClinic {
    id: number;
    name: string;
}

export interface OpenClinicSchedulesEnrollmentFilters {
    period_id: number | null;
    date: string | null;
}
