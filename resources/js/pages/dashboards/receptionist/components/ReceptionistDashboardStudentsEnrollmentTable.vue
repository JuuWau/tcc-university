<script setup lang="ts">
import axios from 'axios';
import { computed, inject, onMounted, ref, watch } from 'vue';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import { AgGridVue } from 'ag-grid-vue3';
import { ReceptionistDashboardKey } from '@/keys/dashboards/receptionist/dashboard';
import { ReceptionistDashboardStudentsFilterKey } from '@/keys/dashboards/receptionist/studentsFilter';


const dashboard = inject(ReceptionistDashboardKey);
const studentsFilter = inject(ReceptionistDashboardStudentsFilterKey);

if (!studentsFilter) {
    throw new Error(
        'ReceptionistDashboardStudentsFilterKey não foi fornecido.',
    );
}

if (!dashboard) {
    throw new Error('ReceptionistDashboardKey não foi fornecido.');
}

interface StudentEnrollment {
    id: number;
    student: string | null;
    clinic: string | null;
    period: string | null;
    start_time: string;
    end_time: string;
    status: string;
    appointments_count: number;
}

const rowData = ref<StudentEnrollment[]>([]);
const loading = ref(false);
const perPage = ref(10);
const search = studentsFilter.search;
const clinicId = studentsFilter.clinicId;
const periodId = studentsFilter.periodId;
const page = studentsFilter.page;
const statusFilter = studentsFilter.statusFilter;
const total = ref(0);
const totalPages = ref(0);

const fromTo = computed(() => {
    const from = (page.value - 1) * perPage.value + 1;
    const to = Math.min(page.value * perPage.value, total.value);

    return total.value ? `${from}-${to} de ${total.value}` : '0';
});

const statusMap: Record<string, { label: string; classes: string }> = {
    active: {
        label: 'Ativo',
        classes: 'bg-green-200 text-green-900',
    },
    canceled: {
        label: 'Cancelado',
        classes: 'bg-red-200 text-red-900',
    },
    missed: {
        label: 'Não compareceu',
        classes: 'bg-slate-300 text-slate-900',
    },
    attended: {
        label: 'Compareceu',
        classes: 'bg-teal-300 text-teal-900',
    },
};

async function fetchStudents() {
    if (loading.value) return;

    loading.value = true;

    try {
        const { data } = await axios.get<{
            data: StudentEnrollment[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
                from: number | null;
                to: number | null;
            };
        }>('/dashboard/receptionist/students', {
            params: {
                page: page.value,
                per_page: perPage.value,
                search: search.value || undefined,
                status: statusFilter.value || undefined,
                clinic_id: clinicId.value || undefined,
                period_id: periodId.value || undefined,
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

const columnDefs = [
    {
        headerName: 'Aluno',
        field: 'student',
        flex: 1,
    },
    {
        headerName: 'Clínica',
        field: 'clinic',
        flex: 1,
    },
    {
        headerName: 'Período',
        field: 'period',
        flex: 1,
    },
    {
        headerName: 'Início',
        field: 'start_time',
        flex: 1,
    },
    {
        headerName: 'Término',
        field: 'end_time',
        flex: 1,
    },
    {
        headerName: 'Agendamentos',
        field: 'appointments_count',
        minWidth: 130,
        sortable: true,
        filter: false,
        cellStyle: { textAlign: 'center' },
        },
    {
        headerName: 'Status',
        field: 'status',
        flex: 1,
        cellRenderer: (params: any) => {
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

watch(
    [
        page,
        perPage,
        statusFilter,
        studentsFilter.search,
        studentsFilter.clinicId,
        studentsFilter.periodId,
    ],
    () => {
        fetchStudents();
    },
    { immediate: true },
);

onMounted(() => {
    fetchStudents();
});
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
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
                    Carregando alunos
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
                v-if="loading && rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Carregando alunos...
            </div>

            <div
                v-else-if="rowData.length === 0"
                class="py-6 text-center text-sm text-gray-500"
            >
                Nenhum aluno encontrado para hoje.
            </div>

            <div
                v-for="student in rowData"
                :key="student.id"
                class="rounded-lg border border-gray-200 p-4"
            >
                <div class="space-y-2 text-sm">
                    <div>
                        <span class="font-medium text-gray-500">Aluno:</span>
                        <span class="text-gray-900">
                            {{ student.student ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Clínica:</span>
                        <span class="text-gray-900">
                            {{ student.clinic ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Período:</span>
                        <span class="text-gray-900">
                            {{ student.period ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Horário:</span>
                        <span class="text-gray-900">
                            {{ student.start_time }} – {{ student.end_time }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Agendamentos:</span>
                        <span class="text-gray-900">
                            {{ student.appointments_count ?? 0 }}
                        </span>
                    </div>

                    <div>
                        <span class="font-medium text-gray-500">Status:</span>
                        <span
                            v-if="statusMap[student.status]"
                            :class="[
                                'ml-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                statusMap[student.status].classes,
                            ]"
                        >
                            {{ statusMap[student.status].label }}
                        </span>
                        <span v-else>{{ student.status }}</span>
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
