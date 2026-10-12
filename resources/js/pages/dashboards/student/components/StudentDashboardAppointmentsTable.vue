<script setup lang="ts">
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import { AgGridVue } from 'ag-grid-vue3';
import StudentDashboardPatientLink from './StudentDashboardPatientLink.vue';
import type { StudentDashboardAppointment } from '@/types/dashboards/student/dashboard';

type SortField = 'patient' | 'clinic' | 'scheduled_start_at' | 'status';
type SortDir = 'asc' | 'desc';

const rowData = ref<StudentDashboardAppointment[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const page = ref(1);
const perPage = ref(10);
const total = ref(0);
const totalPages = ref(0);
const sortField = ref<SortField>('scheduled_start_at');
const sortDir = ref<SortDir>('asc');

const fromTo = computed(() => {
    const from = (page.value - 1) * perPage.value + 1;
    const to = Math.min(page.value * perPage.value, total.value);

    return total.value ? `${from}-${to} de ${total.value}` : '0';
});

const statusMap: Record<string, { label: string; classes: string }> = {
    scheduled: {
        label: 'Agendado',
        classes: 'bg-sky-200 text-sky-900',
    },
    confirmed: {
        label: 'Confirmado',
        classes: 'bg-green-200 text-green-900',
    },
    waiting: {
        label: 'Aguardando',
        classes: 'bg-amber-200 text-amber-900',
    },
    completed: {
        label: 'Concluído',
        classes: 'bg-teal-300 text-teal-900',
    },
    canceled: {
        label: 'Cancelado',
        classes: 'bg-red-200 text-red-900',
    },
    no_show: {
        label: 'Não compareceu',
        classes: 'bg-slate-300 text-slate-900',
    },
    rescheduled: {
        label: 'Remarcado',
        classes: 'bg-amber-300 text-amber-900',
    },
};

function formatDate(date: string) {
    if (!date) {
        return '-';
    }

    return new Date(date).toLocaleString('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

async function fetchAppointments() {
    if (loading.value) {
        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const { data } = await axios.get<{
            data: StudentDashboardAppointment[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
            };
        }>('/dashboard/student/appointments', {
            params: {
                page: page.value,
                per_page: perPage.value,
                sort_field: sortField.value,
                sort_dir: sortDir.value,
            },
        });

        rowData.value = data.data;
        total.value = data.meta.total;
        totalPages.value = data.meta.last_page;
    } catch {
        rowData.value = [];
        total.value = 0;
        totalPages.value = 0;
        error.value = 'Não foi possível carregar os atendimentos.';
    } finally {
        loading.value = false;
    }
}

function goToPage(p: number) {
    if (p >= 1 && p <= totalPages.value) {
        page.value = p;
    }
}

const columnDefs = [
    {
        headerName: 'Data e horário',
        field: 'scheduled_start_at',
        flex: 1,
        sortable: false,
        filter: false,
        valueFormatter: (params: { value: string }) => formatDate(params.value),
    },
    {
        headerName: 'Paciente',
        field: 'patient',
        flex: 1,
        sortable: false,
        filter: false,
        cellRenderer: StudentDashboardPatientLink,
    },
    {
        headerName: 'Clínica',
        field: 'clinic',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Especialidade',
        field: 'specialty',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Status',
        field: 'status',
        flex: 1,
        sortable: false,
        filter: false,
        cellRenderer: (params: { value: string }) => {
            const status = statusMap[params.value];

            if (!status) {
                return params.value ?? '-';
            }

            const element = document.createElement('span');

            element.className = [
                'inline-flex',
                'rounded-full',
                'px-2.5',
                'py-1',
                'text-xs',
                'font-medium',
                status.classes,
            ].join(' ');

            element.textContent = status.label;

            return element;
        },
    },
];

const defaultColDef = {
    flex: 1,
    resizable: true,
    sortable: false,
    filter: false,
};

watch([page, perPage, sortField, sortDir], () => {
    fetchAppointments();
});

onMounted(() => {
    fetchAppointments();
});
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div
            v-if="error"
            class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            {{ error }}
        </div>

        <div
            class="ag-theme-alpine relative hidden md:block"
            style="height: 430px; width: 100%"
        >
            <div
                v-if="loading"
                class="absolute inset-0 z-10 flex items-center justify-center bg-white/70 backdrop-blur-sm"
            >
                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <span
                        class="h-4 w-4 animate-spin rounded-full border-2 border-gray-300 border-t-transparent"
                    ></span>

                    Carregando atendimentos
                </div>
            </div>

            <AgGridVue
                class="ag-theme-alpine h-full"
                :rowData="rowData"
                :columnDefs="columnDefs"
                :defaultColDef="defaultColDef"
                :localeText="AG_GRID_LOCALE_BR"
                :overlayNoRowsTemplate="'Nenhum atendimento futuro nos próximos 30 dias.'"
            />
        </div>

        <div class="space-y-3 md:hidden">
            <div
                v-if="loading && rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Carregando atendimentos...
            </div>

            <div
                v-else-if="rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Nenhum atendimento futuro nos próximos 30 dias.
            </div>

            <div
                v-for="appointment in rowData"
                :key="appointment.id"
                class="rounded-lg border border-gray-200 p-4"
            >
                <div class="space-y-2 text-sm">
                    <div>
                        <span class="font-medium text-gray-500">
                            Data e horário:
                        </span>

                        <span class="text-gray-900">
                            {{ formatDate(appointment.scheduled_start_at) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1">
                        <span class="font-medium text-gray-500">
                            Paciente:
                        </span>

                        <StudentDashboardPatientLink
                            :params="{ data: appointment }"
                        />
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Clínica:
                        </span>

                        <span class="text-gray-900">
                            {{ appointment.clinic ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Especialidade:
                        </span>

                        <span class="text-gray-900">
                            {{ appointment.specialty ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500"> Status: </span>

                        <span
                            v-if="statusMap[appointment.status]"
                            :class="[
                                'ml-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                statusMap[appointment.status].classes,
                            ]"
                        >
                            {{ statusMap[appointment.status].label }}
                        </span>

                        <span v-else>
                            {{ appointment.status }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="totalPages > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-2"
        >
            <p class="text-sm text-gray-600">
                {{ fromTo }}
            </p>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    :disabled="page <= 1"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="goToPage(page - 1)"
                >
                    Anterior
                </button>

                <template v-for="p in totalPages" :key="p">
                    <button
                        v-if="
                            p === 1 ||
                            p === totalPages ||
                            (p >= page - 2 && p <= page + 2)
                        "
                        type="button"
                        :class="[
                            'rounded-md px-3 py-1.5 text-sm transition',
                            p === page
                                ? 'bg-sky-600 text-white shadow'
                                : 'text-gray-600 hover:bg-gray-100',
                        ]"
                        @click="goToPage(p)"
                    >
                        {{ p }}
                    </button>

                    <span
                        v-else-if="p === page - 3 || p === page + 3"
                        class="px-1"
                    >
                        …
                    </span>
                </template>

                <button
                    type="button"
                    :disabled="page >= totalPages"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="goToPage(page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>
    </div>
</template>
