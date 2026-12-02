export interface StudentClinicAttendanceRow {
    clinic: { id: number; name: string };
    period: {
        id: number;
        name: string;
        ended_on: string | null;
        exit_reason: string | null;
        exit_reason_label: string | null;
    };
    is_current_period: boolean;
    open_days: number;
    enrolled_days: number;
    canceled_days_by_period_change: number;
    attended_days: number;
    missed_days: number;
    attendance_percentage: number | null;
    fully_enrolled: boolean;
}
