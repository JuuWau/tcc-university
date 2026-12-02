import { useAppointmentPages } from '@/composables/useAppointmentPages';
import type { StudentAppointment } from '@/types/student/studentAppointment';

export function useStudentAppointments(studentId: number) {
    return useAppointmentPages<StudentAppointment>(
        `/students/${studentId}/appointments`,
    );
}
