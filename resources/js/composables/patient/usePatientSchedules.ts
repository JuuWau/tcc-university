import { useAppointmentPages } from '@/composables/useAppointmentPages';
import type { PatientSchedule } from '@/types/patient/patientSchedule';

export function usePatientSchedules(patientId: number) {
    return useAppointmentPages<PatientSchedule>(
        `/patients/${patientId}/schedules`,
    );
}
