<script setup lang="ts">
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';
import { formatDateBr } from '@/src/utils/formatters';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import { AgGridVue } from 'ag-grid-vue3';
import axios from 'axios';
import { computed, inject, onMounted, ref, watch } from 'vue';

const dashboard = inject(AdminDashboardKey);

if (!dashboard) {
    throw new Error('AdminDashboardKey não foi fornecido.');
}

interface Patient {
    id: number;
    name: string;
    patient_type: string;
    created_at: string;
}

type SortField = 'name' | 'patient_type' | 'created_at';

type SortDir = 'asc' | 'desc';

const rowData = ref<Patient[]>([]);

const loading = ref(false);

const page = ref(1);

const perPage = ref(10);

const total = ref(0);

const totalPages = ref(0);

const sortField = ref<SortField>('created_at');

const sortDir = ref<SortDir>('desc');

const fromTo = computed(() => {
    const from = (page.value - 1) * perPage.value + 1;

    const to = Math.min(page.value * perPage.value, total.value);

    return total.value ? `${from}-${to} de ${total.value}` : '0';
});

async function fetchPatients() {
    if (loading.value) return;

    loading.value = true;

    try {
        const { data } = await axios.get<{
            data: Patient[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
                from: number | null;
                to: number | null;
            };
        }>('/dashboard/admin/patients', {
            params: {
                page: page.value,
                per_page: perPage.value,
                sort_field: sortField.value,
                sort_dir: sortDir.value,
                period: dashboard.period.value,
                start_date: dashboard.startDate.value,
                end_date: dashboard.endDate.value,
            },
        });

        rowData.value = data.data;

        total.value = data.meta.total;

        totalPages.value = data.meta.last_page;
    } finally {
        loading.value = false;
    }
}

function goToPage(p: number) {
    if (p >= 1 && p <= totalPages.value) {
        page.value = p;
    }
}

function formatDate(date: string | null) {
    return formatDateBr(date) || '-';
}

function formatPatientType(type: string) {
    return {
        adult: 'Adulto',
        pediatric: 'Pediátrico',
        pediatrics: 'Pediátrico',
    }[type] ?? type;
}

const columnDefs = [
    {
        headerName: 'Código',
        field: 'id',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Paciente',
        field: 'name',
        flex: 2,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Tipo de paciente',
        field: 'patient_type',
        flex: 1,
        sortable: false,
        filter: false,
        valueFormatter: (params: any) => {
                return formatPatientType(params.value);
        },
    },
    {
        headerName: 'Cadastro',
        field: 'created_at',
        flex: 1,
        sortable: false,
        filter: false,
        valueFormatter: (params: any) => {
            return formatDate(params.value);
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
    fetchPatients();
});

watch(
    [
        () => dashboard.period.value,
        () => dashboard.startDate.value,
        () => dashboard.endDate.value,
    ],
    () => {
        page.value = 1;

        fetchPatients();
    },
);

onMounted(() => {
    fetchPatients();
});
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6 border-b border-gray-200 pb-4">
            <h2 class="text-lg font-semibold text-gray-900">Novos pacientes</h2>

            <p class="text-sm text-gray-500">
                Pacientes cadastrados no período selecionado.
            </p>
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
            />
        </div>

        <div class="space-y-3 md:hidden">
            <div
                v-for="patient in rowData"
                :key="patient.id"
                class="rounded-lg border border-gray-200 p-4"
            >
                <div class="space-y-2 text-sm">
                    <div>
                        <span class="font-medium text-gray-500"> Código: </span>

                        <span class="text-gray-900">
                            {{ patient.id }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Paciente:
                        </span>

                        <span class="text-gray-900">
                            {{ patient.name }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Tipo de paciente:
                        </span>

                        <span class="text-gray-900">
                            {{ formatPatientType(patient.patient_type) }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">
                            Cadastro:
                        </span>

                        <span class="text-gray-900">
                            {{ formatDate(patient.created_at) }}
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
                    @click="goToPage(page - 1)"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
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
                        @click="goToPage(p)"
                        :class="[
                            'rounded-md px-3 py-1.5 text-sm transition',
                            p === page
                                ? 'bg-sky-600 text-white shadow'
                                : 'text-gray-600 hover:bg-gray-100',
                        ]"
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
                    @click="goToPage(page + 1)"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                >
                    Próxima
                </button>
            </div>
        </div>
    </div>
</template>
