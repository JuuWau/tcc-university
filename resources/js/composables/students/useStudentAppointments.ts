import type { StudentAppointment } from '@/types/student/studentAppointment';
import axios from 'axios';
import { ref } from 'vue';

export function useStudentAppointments(studentId: number) {
    const upcomingAppointments = ref<StudentAppointment[]>([]);
    const completedAppointments = ref<StudentAppointment[]>([]);
    const loading = ref(false);

    async function loadAppointments() {
        loading.value = true;

        try {
            const response = await axios.get(
                `/students/${studentId}/appointments`,
            );

            upcomingAppointments.value = response.data.upcoming ?? [];
            completedAppointments.value = response.data.completed ?? [];
        } catch (error) {
            console.error('Erro ao carregar atendimentos:', error);
            upcomingAppointments.value = [];
            completedAppointments.value = [];
        } finally {
            loading.value = false;
        }
    }

    return {
        upcomingAppointments,
        completedAppointments,
        loading,
        loadAppointments,
    };
}
