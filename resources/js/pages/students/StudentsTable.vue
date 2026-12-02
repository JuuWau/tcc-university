<script setup lang="ts">
import { formatPeriodLabel } from '@/src/utils/formatters';
import StatusBadge from '@/components/badges/StatusBadge.vue';
import CreateButton from '@/components/buttons/CreateButton.vue';
import StudentTableActionsButtons from '@/components/buttons/StudentTableActionsButtons.vue';
import { RefreshTableKey } from '@/keys/students/studentKeys';
import { Student } from '@/types/student/student';
import { AgGridVue } from 'ag-grid-vue3';
import axios from 'axios';
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import { usePage } from '@inertiajs/vue3';
import StudentCard from './components/StudentCard.vue';
import BulkChangeStudentPeriodModal from './components/BulkChangeStudentPeriodModal.vue';
import { Pencil, Search } from 'lucide-vue-next';
import BaseInput from '@/components/inputs/BaseInput.vue';
import AppMultiselect from '@/components/AppMultiselect.vue';
import Button from '@/components/ui/button/Button.vue';

defineProps<{
    periods: Array<{
        id: number;
        academic_year: string;
        semester: string;
        calendar_year: string;
    }>;
}>();

const emit = defineEmits([
    'create',
    'edit',
    'delete',
    'view',
    'activate',
    'deactivate',
    'resend',
]);

const pageData = usePage();

const can = (permission: string) => {
    return pageData.props.auth.permissions.includes(permission);
};

type StatusFilter = 'all' | 'pending' | 'active' | 'inactive';
type SortField = 'person.name' | 'registration' | 'created_at';
type SortDir = 'asc' | 'desc';

const refreshTableRef = inject<{ value: (() => void) | null }>(RefreshTableKey);
const gridApi = ref<any>(null);

const rowData = ref<Student[]>([]);
const loading = ref(false);
const page = ref(1);
const perPage = ref(10);
const total = ref(0);
const totalPages = ref(0);
const sortField = ref<SortField>('created_at');
const sortDir = ref<SortDir>('desc');
const activeStatus = ref<StatusFilter>('all');
const activePeriod = ref<number | null>(null);
const selectedStudents = ref<Student[]>([]);
const isChangePeriodModalOpen = ref(false);

const statusContainer = ref<HTMLElement | null>(null);
const hasHorizontalScroll = ref(false);

function checkHorizontalScroll() {
    if (!statusContainer.value) return;

    hasHorizontalScroll.value =
        statusContainer.value.scrollWidth >
        statusContainer.value.clientWidth;
}

const statusLabel: Record<StatusFilter, string> = {
    all: 'Todos',
    pending: 'Pendente',
    active: 'Ativo',
    inactive: 'Inativo',
};

let searchTimeout: number;

const fromTo = computed(() => {
    const f = (page.value - 1) * perPage.value + 1;
    const t = Math.min(page.value * perPage.value, total.value);
    return total.value ? `${f}-${t} de ${total.value}` : '0';
});

const search = ref('');

watch(search, () => {
    clearTimeout(searchTimeout);

    searchTimeout = window.setTimeout(() => {
        page.value = 1;
        fetchStudents();
    }, 400);
});

onMounted(() => {
    fetchStudents();

    if (refreshTableRef) {
        refreshTableRef.value = refetch;
    }

    nextTick(() => {
        checkHorizontalScroll();
    });

    window.addEventListener('resize', checkHorizontalScroll);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', checkHorizontalScroll);
});

function onGridReady(params: any) {
    gridApi.value = params.api;
}

function onSelectionChanged(params: any) {
    selectedStudents.value = params.api
        .getSelectedRows()
        .filter((student: Student) => !student.deleted_at);
}

function isRowSelectable(rowNode: any) {
    return !rowNode.data?.deleted_at;
}

function closeChangePeriodModal() {
    isChangePeriodModalOpen.value = false;
}

async function onStudentsPeriodUpdated() {
    closeChangePeriodModal();
    gridApi.value?.deselectAll();
    selectedStudents.value = [];
    await fetchStudents();
}

async function fetchStudents() {
    if (loading.value) return;
    loading.value = true;
    try {
        const { data } = await axios.get<{
            data: Student[];
            meta: {
                current_page: number;
                last_page: number;
                per_page: number;
                total: number;
                from: number | null;
                to: number | null;
            };
        }>('/students/table', {
            params: {
                page: page.value,
                per_page: perPage.value,
                sort_field: sortField.value,
                sort_dir: sortDir.value,
                status: activeStatus.value,
                period_id: activePeriod.value,
                search: search.value,
            },
        });
        rowData.value = data.data;
        total.value = data.meta.total;
        totalPages.value = data.meta.last_page;
    } finally {
        loading.value = false;
    }
}

function refetch() {
    return fetchStudents();
}

onMounted(() => {
    fetchStudents();
    if (refreshTableRef) {
        refreshTableRef.value = refetch;
    }
});

watch(
    [page, perPage, sortField, sortDir, activeStatus, activePeriod],
    fetchStudents,
    {
        deep: false,
    }
);

function filterByStatus(status: StatusFilter) {
    if (activeStatus.value === status) return;

    activeStatus.value = status;
    page.value = 1;
}

function goToPage(p: number) {
    if (p >= 1 && p <= totalPages.value) {
        page.value = p;
    }
}

const columnDefs = [
    {
        headerName: '',
        checkboxSelection: (params: any) => !params.data?.deleted_at,
        headerCheckboxSelection: true,
        width: 52,
        maxWidth: 52,
        sortable: false,
        filter: false,
        resizable: false,
    },
    {
        headerName: 'Nome',
        field: 'person.name',
        flex: 2,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Registro Acadêmico',
        field: 'registration',
        flex: 1,
        sortable: false,
        filter: false,
    },
    {
        headerName: 'Período',
        colId: 'period',
        sortable: false,
        filter: false,
        valueGetter: (params: any) => {
            const periods = params.data?.periods;
            if (!periods?.length) return '';
            const current =
                periods.find((p: any) => p.pivot?.is_current) || periods[0];
            return formatPeriodLabel(current);
        },
    },
    {
        headerName: 'Status',
        colId: 'status',
        filter: false,
        valueGetter: (params: any) => {
            const student = params.data;
            if (student?.deleted_at) return 'Inativo';
            const invite = student?.user?.invite;
            if (!invite) return 'Ativo';
            if (invite.used_at) return 'Ativo';
            return 'Pendente';
        },
        cellRenderer: StatusBadge,
    },
    {
        headerName: 'Ações',
        colId: 'actions',
        cellClass: 'cell-center',
        cellRenderer: StudentTableActionsButtons,
        cellRendererParams: {
            onView: (student: Student) => emit('edit', student),
            onDeactivate: (student: Student) => emit('deactivate', student),
            onActivate: (student: Student) => emit('activate', student),
            onResend: (student: Student) => emit('resend', student),
            onDelete: (student: Student) => emit('delete', student),
            canDeactivate: (student: Student) => !student.deleted_at,
            canActivate: (student: Student) => !!student.deleted_at,
            isAllowedToActivate: can('students.activate'),
            isAllowedToDeactivate: can('students.deactivate'),
            isAllowedToDelete: can('students.delete'),
            isAllowedToInvite: can('students.delete'),
        },
    },
];

const defaultColDef = {
    flex: 1,
    resizable: true,
    sortable: false,
    filter: false,
};

function onAction(payload: { action: string; student: Student }) {
    const { action, student } = payload;
    if (action === 'view') emit('edit', student);
    if (action === 'deactivate') emit('deactivate', student);
    if (action === 'activate') emit('activate', student);
    if (action === 'resend') emit('resend', student);
    if (action === 'delete') emit('delete', student);
}
</script>

<template>
    <div class="p-6">
        <div
            class="mb-6 flex flex-col gap-4 border-b border-gray-200 pb-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-gray-900">
                    Estudantes
                </h1>
                <p class="text-sm text-gray-500">
                    Gerencie alunos, status e convites
                </p>
            </div>

            <CreateButton
                label="Novo Estudante"
                icon="Plus"
                class="w-full sm:w-auto"
                @click="$emit('create')"
            />
        </div>
        <div class="mb-4">
            <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="min-w-0 flex-1">
                    <div class="relative">
                        <BaseInput
                            v-model="search"
                            type="text"
                            placeholder="Pesquisar por nome ou RA..."
                            :icon="Search"
                        />
                    </div>
                </div>
                <div class="w-full sm:w-72 sm:shrink-0">
                    <AppMultiselect
                        v-model="activePeriod"
                        :options="periods.map((period) => ({ ...period, name: formatPeriodLabel(period) }))"
                        label="name"
                        value-prop="id"
                        placeholder="Todos os períodos"
                        :searchable="true"
                        :can-clear="true"
                        :append-to-body="true"
                        @update:model-value="page = 1"
                    />
                </div>
            </div>
            <div class="mb-4 flex items-center justify-between gap-3">
                <div class="relative min-w-0 flex-1">
                    <div
                        ref="statusContainer"
                        class="flex w-full overflow-x-auto rounded-full bg-gray-100 p-1 pr-8 scrollbar-none sm:inline-flex sm:w-auto sm:pr-1"
                    >
                        <button
                            v-for="s in [
                                'all',
                                'pending',
                                'active',
                                'inactive',
                            ] as StatusFilter[]"
                            :key="s"
                            @click="filterByStatus(s)"
                            class="relative shrink-0 rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition-all"
                            :class="
                                activeStatus === s
                                    ? 'bg-white text-gray-900 shadow'
                                    : 'text-gray-500 hover:text-gray-900'
                            "
                        >
                            {{ statusLabel[s] }}
                        </button>
                    </div>

                    <div
                        v-if="hasHorizontalScroll"
                        class="pointer-events-none absolute top-0 right-0 flex h-full items-center bg-gradient-to-l from-white via-white/80 to-transparent pl-5 sm:hidden"
                    >
                        <span class="pr-2 text-lg text-gray-400">→</span>
                    </div>
                </div>

                <Button
                    v-if="selectedStudents.length && can('students.bulkChangePeriod')"
                    variant="outline"
                    size="sm"
                    class="w-full cursor-pointer sm:w-auto"
                    @click="isChangePeriodModalOpen = true"
                >
                    <Pencil class="mr-2 h-4 w-4" />Mudar período ({{ selectedStudents.length }})
                </Button>
            </div>

            <BulkChangeStudentPeriodModal
                :is-open="isChangePeriodModalOpen"
                :student-ids="selectedStudents.map((student) => student.id)"
                :periods="periods"
                @close="closeChangePeriodModal"
                @updated="onStudentsPeriodUpdated"
            />

            <div
                class="ag-theme-alpine relative hidden md:block"
                style="height: 500px; width: 100%"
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
                    :context="{ emit: onAction }"
                    :components="{ StudentTableActionsButtons }"
                    @grid-ready="onGridReady"
                    rowSelection="multiple"
                    :rowMultiSelectWithClick="false"
                    :suppressRowClickSelection="true"
                    :isRowSelectable="isRowSelectable"
                    @selection-changed="onSelectionChanged"
                    :localeText="AG_GRID_LOCALE_BR"
                />
            </div>

                <div class="space-y-3 md:hidden">
                    <div v-for="student in rowData" :key="student.id" class="flex items-start gap-2">
                        <input
                            type="checkbox"
                            class="mt-4 h-4 w-4 rounded border-gray-300 text-sky-600"
                            :disabled="!!student.deleted_at"
                            :checked="selectedStudents.some((selected) => selected.id === student.id)"
                            @change="(event) => {
                                const checked = (event.target as HTMLInputElement).checked;
                                selectedStudents = checked
                                    ? [...selectedStudents, student]
                                    : selectedStudents.filter((selected) => selected.id !== student.id);
                            }"
                        />
                        <StudentCard
                            class="min-w-0 flex-1"
                            :student="student"
                            :is-allowed-to-activate="can('students.activate')"
                            :is-allowed-to-deactivate="can('students.deactivate')"
                            :is-allowed-to-delete="can('students.delete')"
                            :is-allowed-to-invite="can('students.delete')"
                            @edit="emit('edit', $event)"
                            @deactivate="emit('deactivate', $event)"
                            @activate="emit('activate', $event)"
                            @resend="emit('resend', $event)"
                            @delete="emit('delete', $event)"
                        />
                    </div>
                </div>
            </div>
        <div
            v-if="totalPages > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-2"
        >
            <p class="text-sm text-gray-600">{{ fromTo }}</p>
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
