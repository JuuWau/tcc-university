<script setup lang="ts">
import { provide, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { useStudentDashboard } from '@/composables/dashboards/student/useStudentDashboard';
import { StudentDashboardKey } from '@/keys/dashboards/student/dashboard';
import { ChevronDown, RefreshCcw } from 'lucide-vue-next';
import StudentDashboardSummaryCards from './components/StudentDashboardSummaryCards.vue';
import StudentDashboardSchedule from './components/StudentDashboardSchedule.vue';
import StudentDashboardAppointmentsTable from './components/StudentDashboardAppointmentsTable.vue';
import StudentDashboardPatientsTable from './components/StudentDashboardPatientsTable.vue';

const dashboard = useStudentDashboard();

provide(StudentDashboardKey, dashboard);

const showSchedule = ref(true);
const showAppointments = ref(true);
const showPatients = ref(true);

dashboard.loadDashboard();
</script>

<template>
    <div class="space-y-6 p-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <PageHeader
                    title="Dashboard"
                    description="Consulte sua programação clínica dos próximos 30 dias, seus atendimentos e seus pacientes vinculados."
                />

                <button
                    type="button"
                    class="rounded-lg border border-gray-300 bg-white p-2 text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                    :disabled="dashboard.loading.value"
                    title="Atualizar"
                    @click="dashboard.loadDashboard()"
                >
                    <RefreshCcw :size="18" />
                </button>
            </div>

            <div class="mt-3 flex flex-col gap-1 text-sm text-gray-500 sm:flex-row sm:items-center sm:gap-3">
                <span class="capitalize">
                    {{
                        new Date().toLocaleDateString('pt-BR', {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric',
                        })
                    }}
                </span>
                <span class="hidden text-gray-300 sm:inline">·</span>
                <span>
                    Programação e próximos atendimentos: próximos 30 dias
                </span>
            </div>
        </div>

        <div
            v-if="dashboard.loading.value"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            Carregando...
        </div>

        <div
            v-else-if="dashboard.error.value"
            class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700 shadow-sm"
        >
            {{ dashboard.error.value }}
        </div>

        <template v-else-if="dashboard.dashboard.value">
            <StudentDashboardSummaryCards />

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                    :aria-expanded="showSchedule"
                    @click="showSchedule = !showSchedule"
                >
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Minha programação clínica
                        </h2>

                        <p class="text-xs text-gray-500">
                            Dias com atendimentos nos próximos 30 dias.
                        </p>
                    </div>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': showSchedule }"
                    />
                </button>

                <div v-if="showSchedule" class="border-t border-gray-100">
                    <StudentDashboardSchedule />
                </div>
            </div>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                    :aria-expanded="showAppointments"
                    @click="showAppointments = !showAppointments"
                >
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Próximos atendimentos
                        </h2>

                        <p class="text-xs text-gray-500">
                            Agendamentos futuros dos próximos 30 dias, ordenados por data e horário.
                        </p>
                    </div>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': showAppointments }"
                    />
                </button>

                <div v-if="showAppointments" class="border-t border-gray-100">
                    <StudentDashboardAppointmentsTable />
                </div>
            </div>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                    :aria-expanded="showPatients"
                    @click="showPatients = !showPatients"
                >
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Meus pacientes
                        </h2>

                        <p class="text-xs text-gray-500">
                            Todos os pacientes vinculados a você, sem recorte de período.
                        </p>
                    </div>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': showPatients }"
                    />
                </button>

                <div v-if="showPatients" class="border-t border-gray-100">
                    <StudentDashboardPatientsTable />
                </div>
            </div>
        </template>
    </div>
</template>
