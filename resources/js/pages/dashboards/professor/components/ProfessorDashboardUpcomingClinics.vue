<script setup lang="ts">
import axios from 'axios';
import { computed, inject, onMounted, ref, watch } from 'vue';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';
import { formatDateBr, formatTime } from '@/src/utils/formatters';
import type { ProfessorDashboardUpcomingSession } from '@/types/dashboards/professor/dashboard';

const dashboard = inject(ProfessorDashboardKey);

if (!dashboard) {
    throw new Error('ProfessorDashboardKey não foi fornecido.');
}

const sessions = ref<ProfessorDashboardUpcomingSession[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const page = ref(1);
const perPage = ref(5);
const total = ref(0);
const totalPages = ref(0);

const fromTo = computed(() => {
    if (!total.value) return '0';

    const from = (page.value - 1) * perPage.value + 1;
    const to = Math.min(page.value * perPage.value, total.value);

    return `${from}-${to} de ${total.value}`;
});

async function loadUpcomingSessions(nextPage = page.value) {
    if (loading.value) return;

    loading.value = true;
    error.value = null;

    try {
        const { data } = await axios.get<{
            data: ProfessorDashboardUpcomingSession[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
            };
        }>('/dashboard/professor/upcoming-sessions', {
            params: {
                page: nextPage,
                per_page: perPage.value,
            },
        });

        sessions.value = data.data;
        page.value = data.meta.current_page;
        perPage.value = data.meta.per_page;
        total.value = data.meta.total;
        totalPages.value = data.meta.last_page;
    } catch {
        sessions.value = [];
        total.value = 0;
        totalPages.value = 0;
        error.value = 'Não foi possível carregar as próximas clínicas.';
    } finally {
        loading.value = false;
    }
}

function goToPage(nextPage: number) {
    if (nextPage >= 1 && nextPage <= totalPages.value && nextPage !== page.value) {
        void loadUpcomingSessions(nextPage);
    }
}

onMounted(() => {
    void loadUpcomingSessions();
});

watch(
    () => dashboard.dashboard.value,
    (next, previous) => {
        if (next && next !== previous) {
            void loadUpcomingSessions();
        }
    },
);
</script>

<template>
    <div class="space-y-3 p-5">
        <div
            v-if="loading && sessions.length === 0"
            class="py-8 text-center text-sm text-gray-500"
        >
            Carregando próximas clínicas...
        </div>

        <div
            v-else-if="error"
            class="py-8 text-center text-sm text-red-600"
        >
            <p>{{ error }}</p>
            <button
                type="button"
                class="mt-2 font-medium text-sky-700 hover:underline"
                @click="loadUpcomingSessions()"
            >
                Tentar novamente
            </button>
        </div>

        <div
            v-else-if="sessions.length === 0"
            class="py-8 text-center text-sm text-gray-500"
        >
            Não há próximas clínicas cadastradas para você.
        </div>

        <ul
            v-else
            class="divide-y divide-gray-100 rounded-lg border border-gray-200"
        >
            <li
                v-for="session in sessions"
                :key="session.id"
                class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="text-sm font-medium text-gray-900">
                        {{ session.clinic ?? 'Clínica não informada' }}
                    </p>

                    <p class="text-xs text-gray-500">
                        {{ session.period ?? 'Período não informado' }}
                    </p>
                </div>

                <p class="text-xs text-gray-500 sm:text-right">
                    {{ formatDateBr(session.date) }}
                    ·
                    {{ formatTime(session.start_time) }} – {{ formatTime(session.end_time) }}
                </p>
            </li>
        </ul>

        <div
            v-if="total > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-2"
        >
            <p class="text-sm text-gray-600">
                {{ fromTo }}
            </p>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    :disabled="page <= 1 || loading"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                    @click="goToPage(page - 1)"
                >
                    Anterior
                </button>

                <button
                    v-for="pageNumber in totalPages"
                    :key="pageNumber"
                    type="button"
                    :disabled="loading"
                    :class="[
                        'rounded px-3 py-1 text-sm disabled:opacity-50',
                        pageNumber === page
                            ? 'bg-sky-600 text-white'
                            : 'text-gray-600 hover:bg-gray-100',
                    ]"
                    @click="goToPage(pageNumber)"
                >
                    {{ pageNumber }}
                </button>

                <button
                    type="button"
                    :disabled="page >= totalPages || loading"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                    @click="goToPage(page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>
    </div>
</template>
