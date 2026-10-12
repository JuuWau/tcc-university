<script setup lang="ts">
import { provide, ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { useProfessorDashboard } from '@/composables/dashboards/professor/useProfessorDashboard';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';
import { ChevronDown, RefreshCcw } from 'lucide-vue-next';
import ProfessorDashboardSummaryCards from './components/ProfessorDashboardSummaryCards.vue';
import ProfessorDashboardTodayClinics from './components/ProfessorDashboardTodayClinics.vue';
import ProfessorDashboardUpcomingClinics from './components/ProfessorDashboardUpcomingClinics.vue';

const dashboard = useProfessorDashboard();

provide(ProfessorDashboardKey, dashboard);

const showToday = ref(true);
const showUpcoming = ref(true);

dashboard.loadDashboard();
</script>

<template>
    <div class="space-y-6 p-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <PageHeader
                    title="Dashboard"
                    description="Acompanhe as clínicas do dia e consulte os atendimentos agendados."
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

        <div
            v-else-if="dashboard.error.value"
            class="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700 shadow-sm"
        >
            {{ dashboard.error.value }}
        </div>

        <template v-else-if="dashboard.dashboard.value">
            <ProfessorDashboardSummaryCards />

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                    :aria-expanded="showToday"
                    @click="showToday = !showToday"
                >
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Clínicas de hoje
                        </h2>

                        <p class="text-xs text-gray-500">
                            Sessões em que você é responsável e os atendimentos correspondentes.
                        </p>
                    </div>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': showToday }"
                    />
                </button>

                <div v-if="showToday" class="border-t border-gray-100">
                    <ProfessorDashboardTodayClinics />
                </div>
            </div>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50"
                    :aria-expanded="showUpcoming"
                    @click="showUpcoming = !showUpcoming"
                >
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Próximas clínicas
                        </h2>

                        <p class="text-xs text-gray-500">
                            Próximos compromissos em que você é responsável.
                        </p>
                    </div>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': showUpcoming }"
                    />
                </button>

                <div v-if="showUpcoming" class="border-t border-gray-100">
                    <ProfessorDashboardUpcomingClinics />
                </div>
            </div>
        </template>
    </div>
</template>
