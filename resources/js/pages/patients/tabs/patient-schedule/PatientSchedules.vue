<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { usePatientScheduleBooking } from '@/composables/patient/usePatientScheduleBooking';
import { usePatientSchedules } from '@/composables/patient/usePatientSchedules';
import { PatientTabContextKey } from '@/keys/patients/patientKeys';
import { PatientScheduleBookingContextKey } from '@/keys/patients/patientScheduleBookingKeys';
import { inject, onMounted, provide, reactive, ref } from 'vue';

import Button from '@/components/ui/button/Button.vue';
import { usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import PatientScheduleBooking from './components/PatientScheduleBooking.vue';
import PatientScheduleCard from './components/PatientScheduleCard.vue';
import PatientScheduleSection from './components/PatientScheduleSection.vue';

const page = usePage();

const can = (permission: string) => {
    return page.props.auth.permissions?.includes(permission) ?? false;
};

const patientContext = inject(PatientTabContextKey);

if (!patientContext) {
    throw new Error('PatientTabContext não foi fornecido.');
}

const patientId = patientContext.patient.value.id;
const patientName = patientContext.patient.value.name;

const open = reactive({ upcoming: true, completed: true });
const bookingOpen = ref(false);

const { pages, loadAppointments: loadSchedules } =
    usePatientSchedules(patientId);
const sections = [
    {
        key: 'upcoming',
        page: pages.upcoming,
        title: 'Próximos agendamentos',
        description: 'Horários futuros do paciente',
        emptyMessage: 'Nenhum próximo agendamento.',
    },
    {
        key: 'completed',
        page: pages.completed,
        title: 'Agendamentos realizados ou passados',
        description: 'Histórico de atendimentos do paciente',
        emptyMessage: 'Nenhum agendamento anterior.',
    },
] as const;

const booking = usePatientScheduleBooking(patientId, patientName);

provide(PatientScheduleBookingContextKey, booking);

onMounted(() => {
    void loadSchedules();
});

function startBooking() {
    bookingOpen.value = true;
}

function cancelBooking() {
    bookingOpen.value = false;
    void loadSchedules();
}
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <PageHeader
                title="Agendamentos"
                description="Consulte e gerencie os agendamentos do paciente."
            >
                <template #actions>
                    <Button
                        v-if="
                            !bookingOpen &&
                            can('patients.personal-page.manageAppointments')
                        "
                        class="cursor-pointer rounded-xl bg-sky-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-sky-700"
                        @click="startBooking"
                    >
                        + Gerenciar Atendimentos
                    </Button>

                    <Button
                        v-else-if="
                            bookingOpen &&
                            can('patients.personal-page.manageAppointments')
                        "
                        variant="outline"
                        class="w-full sm:w-auto"
                        @click="cancelBooking"
                    >
                        <ArrowLeft class="h-4 w-4" /> Voltar
                    </Button>
                </template>
            </PageHeader>

            <div class="mt-6">
                <PatientScheduleBooking v-if="bookingOpen" />

                <div v-else class="space-y-4">
                    <PatientScheduleSection
                        v-for="section in sections"
                        :key="section.key"
                        v-model:open="open[section.key]"
                        :title="section.title"
                        :description="section.description"
                        :pagination="section.page.pagination"
                        :loading="section.page.loading"
                        @change-page="loadSchedules(section.key, $event)"
                    >
                        <div
                            v-if="section.page.loading"
                            class="py-4 text-sm text-gray-500"
                            role="status"
                        >
                            Carregando agendamentos...
                        </div>

                        <div
                            v-else-if="section.page.error"
                            class="py-4 text-sm text-red-600"
                            role="alert"
                        >
                            Não foi possível carregar os agendamentos.
                        </div>

                        <div
                            v-else-if="section.page.appointments.length === 0"
                            class="py-4 text-sm text-gray-500"
                        >
                            {{ section.emptyMessage }}
                        </div>

                        <div v-else class="space-y-3">
                            <PatientScheduleCard
                                v-for="appointment in section.page.appointments"
                                :key="appointment.id"
                                :appointment="appointment"
                            />
                        </div>
                    </PatientScheduleSection>
                </div>
            </div>
        </div>
    </div>
</template>
