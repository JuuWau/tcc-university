<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { useStudentAppointments } from '@/composables/students/useStudentAppointments';
import { StudentTabContextKey } from '@/keys/students/studentKeys';
import PatientScheduleSection from '@/pages/patients/tabs/patient-schedule/components/PatientScheduleSection.vue';
import StudentAppointmentCard from '@/pages/students/tabs/components/StudentAppointmentCard.vue';
import { inject, onMounted, ref } from 'vue';

const studentContext = inject(StudentTabContextKey);

if (!studentContext) {
    throw new Error('StudentTabContext não foi fornecido.');
}

const upcomingOpen = ref(true);
const completedOpen = ref(true);

const {
    upcomingAppointments,
    completedAppointments,
    loading,
    loadAppointments,
} = useStudentAppointments(studentContext.student.value.id);

onMounted(async () => {
    await loadAppointments();
});
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <PageHeader
                title="Atendimentos"
                description="Consulte os próximos atendimentos e o histórico do estudante."
            />

            <div class="mt-6 space-y-4">
                <PatientScheduleSection
                    v-model:open="upcomingOpen"
                    title="Próximos atendimentos"
                    description="Horários futuros do estudante"
                    :count="upcomingAppointments.length"
                >
                    <div v-if="loading" class="py-4 text-sm text-gray-500">
                        Carregando atendimentos...
                    </div>

                    <div
                        v-else-if="upcomingAppointments.length === 0"
                        class="py-4 text-sm text-gray-500"
                    >
                        Nenhum próximo atendimento.
                    </div>

                    <div v-else class="space-y-3">
                        <StudentAppointmentCard
                            v-for="appointment in upcomingAppointments"
                            :key="appointment.id"
                            :appointment="appointment"
                        />
                    </div>
                </PatientScheduleSection>

                <PatientScheduleSection
                    v-model:open="completedOpen"
                    title="Atendimentos realizados ou passados"
                    description="Histórico de atendimentos do estudante"
                    :count="completedAppointments.length"
                >
                    <div v-if="loading" class="py-4 text-sm text-gray-500">
                        Carregando atendimentos...
                    </div>

                    <div
                        v-else-if="completedAppointments.length === 0"
                        class="py-4 text-sm text-gray-500"
                    >
                        Nenhum atendimento anterior.
                    </div>

                    <div v-else class="space-y-3">
                        <StudentAppointmentCard
                            v-for="appointment in completedAppointments"
                            :key="appointment.id"
                            :appointment="appointment"
                        />
                    </div>
                </PatientScheduleSection>
            </div>
        </div>
    </div>
</template>
