export interface AttendanceClinic {
    clinic_id: number;
    clinic_name: string;
}

export interface AttendanceDate {
    id: number;
    label: string;
    date: string;
    editable: boolean;
}

export interface AttendanceStudent {
    id: number;
    student_id: number;
    name: string | null;
    registration: string | null;
    attended: boolean;
}

export type AttendanceReopeningStatus =
    | 'pending'
    | 'approved'
    | 'rejected'
    | 'expired';

export interface AttendanceSession {
    students: AttendanceStudent[];
    revision: string;
    editable: boolean;
    can_request_reopening: boolean;
    reopening: {
        status: AttendanceReopeningStatus;
        expires_at: string | null;
    } | null;
}

export interface AttendanceReopening {
    id: number;
    status: AttendanceReopeningStatus;
    reason: string;
    details: string | null;
    requested_at: string;
    reviewed_at: string | null;
    expires_at: string | null;
    professor: string | null;
    reviewer: string | null;
    clinic: string | null;
    period: string | null;
    date: string | null;
    start_time: string;
    end_time: string;
}
