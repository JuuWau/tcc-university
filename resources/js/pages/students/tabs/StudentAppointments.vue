<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { useStudentAppointments } from '@/composables/students/useStudentAppointments';
import { StudentTabContextKey } from '@/keys/students/studentKeys';
import PatientScheduleSection from '@/pages/patients/tabs/patient-schedule/components/PatientScheduleSection.vue';
import StudentAppointmentCard from '@/pages/students/tabs/components/StudentAppointmentCard.vue';
import { inject, onMounted, reactive } from 'vue';

const studentContext = inject(StudentTabContextKey);

if (!studentContext) {
    throw new Error('StudentTabContext não foi fornecido.');
}

const { pages, loadAppointments } = useStudentAppointments(
    studentContext.student.value.id,
);
const sections = [
    {
        key: 'upcoming',
        page: pages.upcoming,
        title: 'Próximos atendimentos',
        description: 'Horários futuros do estudante',
        emptyMessage: 'Nenhum próximo atendimento.',
    },
    {
        key: 'completed',
        page: pages.completed,
        title: 'Atendimentos realizados ou passados',
        description: 'Histórico de atendimentos do estudante',
        emptyMessage: 'Nenhum atendimento anterior.',
    },
] as const;
const open = reactive({ upcoming: true, completed: true });

onMounted(() => {
    void loadAppointments();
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
                    v-for="section in sections"
                    :key="section.key"
                    v-model:open="open[section.key]"
                    :title="section.title"
                    :description="section.description"
                    :pagination="section.page.pagination"
                    :loading="section.page.loading"
                    @change-page="loadAppointments(section.key, $event)"
                >
                    <div
                        v-if="section.page.loading"
                        class="py-4 text-sm text-gray-500"
                        role="status"
                    >
                        Carregando atendimentos...
                    </div>

                    <div
                        v-else-if="section.page.error"
                        class="py-4 text-sm text-red-600"
                        role="alert"
                    >
                        Não foi possível carregar os atendimentos.
                    </div>

                    <div
                        v-else-if="section.page.appointments.length === 0"
                        class="py-4 text-sm text-gray-500"
                    >
                        {{ section.emptyMessage }}
                    </div>

                    <div v-else class="space-y-3">
                        <StudentAppointmentCard
                            v-for="appointment in section.page.appointments"
                            :key="appointment.id"
                            :appointment="appointment"
                        />
                    </div>
                </PatientScheduleSection>
            </div>
        </div>
    </div>
</template>
