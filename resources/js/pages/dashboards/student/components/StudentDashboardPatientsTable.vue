<script setup lang="ts">
import { formatDateTimeShortBr } from '@/src/utils/formatters';
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import { AgGridVue } from 'ag-grid-vue3';
import StudentDashboardPatientLink from './StudentDashboardPatientLink.vue';
import type { StudentDashboardPatient } from '@/types/dashboards/student/dashboard';

type SortField = 'name' | 'appointments_count';
type SortDir = 'asc' | 'desc';

const rowData = ref<StudentDashboardPatient[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const page = ref(1);
const perPage = ref(10);
const total = ref(0);
const totalPages = ref(0);
const sortField = ref<SortField>('name');
const sortDir = ref<SortDir>('asc');

const fromTo = computed(() => {
    const from = (page.value - 1) * perPage.value + 1;
    const to = Math.min(page.value * perPage.value, total.value);

    return total.value ? `${from}-${to} de ${total.value}` : '0';
});

function formatDate(date: string | null) {
    if (!date) {
        return '-';
    }

    return formatDateTimeShortBr(date);
}

function appointmentLabel(patient: StudentDashboardPatient) {
    if (patient.next_appointment_at) {
        return `Próximo: ${formatDate(patient.next_appointment_at)}`;
    }

    if (patient.last_appointment_at) {
        return `Último: ${formatDate(patient.last_appointment_at)}`;
    }

    return 'Sem atendimentos';
}

async function fetchPatients() {
    if (loading.value) {
        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const { data } = await axios.get<{
            data: StudentDashboardPatient[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
            };
        }>('/dashboard/student/patients', {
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
        error.value = 'Não foi possível carregar os pacientes.';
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
        headerName: 'Paciente',
        field: 'name',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Clínica',
        field: 'clinic',
        flex: 1,
        sortable: false,
        filter: false,
        valueFormatter: (params: { value: string | null }) => params.value ?? '-',
    },
    {
        headerName: 'Especialidade',
        field: 'specialty',
        flex: 1,
        sortable: false,
        filter: false,
        valueFormatter: (params: { value: string | null }) => params.value ?? '-',
    },
    {
        headerName: 'Atendimentos',
        field: 'appointments_count',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Último / próximo',
        field: 'next_appointment_at',
        flex: 1.2,
        sortable: false,
        filter: false,
        valueGetter: (params: { data: StudentDashboardPatient }) =>
            appointmentLabel(params.data),
    },
    {
        headerName: 'Ações',
        field: 'id',
        flex: 0.8,
        minWidth: 140,
        sortable: false,
        filter: false,
        cellRenderer: StudentDashboardPatientLink,
        cellStyle: { textAlign: 'center' },
    },
];

const defaultColDef = {
    flex: 1,
    resizable: true,
    sortable: false,
    filter: false,
};

watch([page, perPage, sortField, sortDir], () => {
    fetchPatients();
});

onMounted(() => {
    fetchPatients();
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

                    Carregando pacientes
                </div>
            </div>

            <AgGridVue
                class="ag-theme-alpine h-full"
                :rowData="rowData"
                :columnDefs="columnDefs"
                :defaultColDef="defaultColDef"
                :localeText="AG_GRID_LOCALE_BR"
                :overlayNoRowsTemplate="'Você ainda não possui pacientes vinculados.'"
            />
        </div>

        <div class="space-y-3 md:hidden">
            <div
                v-if="loading && rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Carregando pacientes...
            </div>

            <div
                v-else-if="rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Você ainda não possui pacientes vinculados.
            </div>

            <div
                v-for="patient in rowData"
                :key="patient.id"
                class="rounded-lg border border-gray-200 p-4"
            >
                <div class="space-y-2 text-sm">
                    <div class="flex items-center gap-1">
                        <span class="font-medium text-gray-500">Nome:</span>
                        <span class="text-gray-900">{{ patient.name }}</span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Clínica:</span>
                        <span class="text-gray-900">
                            {{ patient.clinic ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Especialidade:
                        </span>
                        <span class="text-gray-900">
                            {{ patient.specialty ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Atendimentos:
                        </span>
                        <span class="text-gray-900">
                            {{ patient.appointments_count }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Último / próximo:
                        </span>
                        <span class="text-gray-900">
                            {{ appointmentLabel(patient) }}
                        </span>
                    </div>

                    <div class="flex justify-end border-t border-gray-100 pt-3">
                        <StudentDashboardPatientLink
                            :params="{ data: patient }"
                        />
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
