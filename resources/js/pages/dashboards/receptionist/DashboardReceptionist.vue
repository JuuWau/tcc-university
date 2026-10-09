<script setup lang="ts">
import { computed, provide, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import { useReceptionistDashboard } from '@/composables/dashboards/receptionist/useReceptionistDashboard';
import { useReceptionistDashboardFilters } from '@/composables/dashboards/receptionist/useReceptionistDashboardFilters';
import { ReceptionistDashboardKey } from '@/keys/dashboards/receptionist/dashboard';
import { ReceptionistDashboardAppointmentsFilterKey } from '@/keys/dashboards/receptionist/appointmentsFilter';
import { ReceptionistDashboardStudentsFilterKey } from '@/keys/dashboards/receptionist/studentsFilter';
import ReceptionistDashboardSummaryCards from './components/ReceptionistDashboardSummaryCards.vue';
import ReceptionistDashboardAppointmentsFilters from './components/ReceptionistDashboardAppointmentsFilters.vue';
import ReceptionistDashboardAppointmentsTable from './components/ReceptionistDashboardAppointmentsTable.vue';
import ReceptionistDashboardStudentsEnrollmentTable from './components/ReceptionistDashboardStudentsEnrollmentTable.vue';
import { ChevronDown, RefreshCcw } from 'lucide-vue-next';

const dashboard = useReceptionistDashboard();
const filters = useReceptionistDashboardFilters();

const appointmentsFilter = {
    ...filters,
    page: ref(1),
};

const studentsFilter = {
    ...filters,
    page: ref(1),
};

provide(ReceptionistDashboardKey, dashboard);
provide(ReceptionistDashboardAppointmentsFilterKey, appointmentsFilter);
provide(ReceptionistDashboardStudentsFilterKey, studentsFilter);

const showFilters = ref(false);
const showAppointments = ref(true);
const showStudents = ref(true);

const activeFiltersCount = computed(() => {
    let count = 0;

    if (filters.search.value) count++;
    if (filters.clinicId.value) count++;
    if (filters.periodId.value) count++;
    if (filters.statusFilter.value) count++;

    return count;
});

const hasActiveFilters = computed(() => activeFiltersCount.value > 0);

watch(
    [
        filters.search,
        filters.clinicId,
        filters.periodId,
        filters.statusFilter,
    ],
    () => {
        appointmentsFilter.page.value = 1;
        studentsFilter.page.value = 1;
    },
);

dashboard.loadDashboard();
dashboard.loadClinics();
dashboard.loadPeriods();
</script>

<template>
        <div class="space-y-6 p-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <PageHeader
                        title="Dashboard"
                        description="Visão geral dos atendimentos de hoje."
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

                <div class="mt-3 text-sm capitalize text-gray-500">
                    {{
                        new Date().toLocaleDateString('pt-BR', {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric',
                        })
                    }}
                </div>
            </div>

            <div
                v-if="dashboard.loading.value"
                class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
            >
                Carregando...
            </div>

            <template v-else-if="dashboard.dashboard.value">
                <ReceptionistDashboardSummaryCards />

                <!-- Filtros -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
                    <button
                        type="button"
                        class="flex w-full cursor-pointer items-center justify-between px-5 py-4 text-left"
                        :aria-expanded="showFilters"
                        @click="showFilters = !showFilters"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M22 3H2l8 9.46V19l4 2v-8.54L22 3Z"
                                    />
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-sm font-semibold text-gray-900">
                                    Filtros
                                </h2>

                                <p class="text-xs text-gray-500">
                                    Refine os atendimentos de hoje
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <span
                                v-if="hasActiveFilters"
                                class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700"
                            >
                                {{ activeFiltersCount }}
                                {{
                                    activeFiltersCount === 1
                                        ? 'filtro'
                                        : 'filtros'
                                }}
                                aplicado{{
                                    activeFiltersCount === 1 ? '' : 's'
                                }}
                            </span>

                            <ChevronDown
                                :size="20"
                                class="shrink-0 text-gray-500 transition-transform duration-200"
                                :class="{ 'rotate-180': showFilters }"
                            />
                        </div>
                    </button>

                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="max-h-0 opacity-0"
                        enter-to-class="max-h-[400px] opacity-100"
                        leave-active-class="transition-all duration-250 ease-in"
                        leave-from-class="max-h-[400px] opacity-100"
                        leave-to-class="max-h-0 opacity-0"
                    >
                        <div
                            v-if="showFilters"
                            class="overflow-hidden border-t border-gray-100"
                        >
                            <ReceptionistDashboardAppointmentsFilters />
                        </div>
                    </Transition>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                        :aria-expanded="showAppointments"
                        @click="showAppointments = !showAppointments"
                    >
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900">
                                Agendamentos de hoje
                            </h2>

                            <p class="text-xs text-gray-500">
                                Consulte os atendimentos agendados para hoje.
                            </p>
                        </div>

                        <ChevronDown
                            :size="20"
                            class="shrink-0 text-gray-500 transition-transform duration-200"
                            :class="{ 'rotate-180': showAppointments }"
                        />
                    </button>

                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="max-h-0 opacity-0"
                        enter-to-class="max-h-[2000px] opacity-100"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="max-h-[2000px] opacity-100"
                        leave-to-class="max-h-0 opacity-0"
                    >
                        <div
                            v-if="showAppointments"
                            class="border-t border-gray-100"
                        >
                            <ReceptionistDashboardAppointmentsTable />
                        </div>
                    </Transition>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <button
                        type="button"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                        :aria-expanded="showStudents"
                        @click="showStudents = !showStudents"
                    >
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900">
                                Alunos inscritos nas clínicas de hoje
                            </h2>

                            <p class="text-xs text-gray-500">
                                Consulte os alunos inscritos nos horários de hoje.
                            </p>
                        </div>

                        <ChevronDown
                            :size="20"
                            class="shrink-0 text-gray-500 transition-transform duration-200"
                            :class="{ 'rotate-180': showStudents }"
                        />
                    </button>

                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="max-h-0 opacity-0"
                        enter-to-class="max-h-[2000px] opacity-100"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="max-h-[2000px] opacity-100"
                        leave-to-class="max-h-0 opacity-0"
                    >
                        <div
                            v-if="showStudents"
                            class="border-t border-gray-100"
                        >
                            <ReceptionistDashboardStudentsEnrollmentTable />
                        </div>
                    </Transition>
                </div>
            </template>
        </div>
</template>
