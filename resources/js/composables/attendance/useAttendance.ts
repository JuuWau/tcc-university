import type {
    AttendanceDate,
    AttendanceReopening,
    AttendanceSession,
    AttendanceStudent,
} from '@/types/attendance/attendance';
import type { PaginationMeta } from '@/types/pagination';
import axios from 'axios';

export function useAttendance() {
    async function loadDates(
        clinicId: number,
        periodId: number,
        signal: AbortSignal,
    ) {
        const { data } = await axios.get<{ dates: AttendanceDate[] }>(
            `/attendance/clinics/${clinicId}/dates`,
            { params: { period_id: periodId }, signal },
        );

        return data.dates;
    }

    async function loadStudents(slotId: number) {
        const { data } = await axios.get<AttendanceSession>(
            `/attendance/schedule-slots/${slotId}/students`,
        );

        return data;
    }

    async function updateAttendance(
        slotId: number,
        revision: string,
        students: Pick<AttendanceStudent, 'id' | 'attended'>[],
    ) {
        const { data } = await axios.put<{ message: string; revision: string }>(
            `/attendance/schedule-slots/${slotId}`,
            { revision, students },
        );

        return data;
    }

    async function requestReopening(
        slotId: number,
        reason: string,
        details: string,
    ) {
        const { data } = await axios.post<{ message: string }>(
            `/attendance/schedule-slots/${slotId}/reopenings`,
            { reason, details },
        );

        return data;
    }

    async function loadReopenings(view: 'pending' | 'history', page: number) {
        const { data } = await axios.get<{
            data: AttendanceReopening[];
            meta: PaginationMeta;
        }>('/attendance/reopenings', { params: { view, page } });

        return data;
    }

    async function reviewReopening(
        id: number,
        decision: 'approved' | 'rejected',
    ) {
        const { data } = await axios.patch<{ message: string }>(
            `/attendance/reopenings/${id}`,
            { decision },
        );

        return data;
    }

    return {
        loadDates,
        loadStudents,
        updateAttendance,
        requestReopening,
        loadReopenings,
        reviewReopening,
    };
}
