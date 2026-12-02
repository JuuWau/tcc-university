export interface Period {
    id: number;
    academic_year: number;
    semester: number;
    calendar_year: number;
    pivot?: { is_current: boolean | 0 | 1; ended_at?: string | null };
    created_at?: string;
    updated_at?: string;
}
