<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import CreateButton from '@/components/buttons/CreateButton.vue';
import DeleteButton from '@/components/buttons/DeleteButton.vue';
import OpenClinicSchedulesActionsButtons from '@/components/buttons/OpenClinicSchedulesActionsButtons.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import LoadingSpinner from '@/components/ui/spinner/Spinner.vue';
import { Button } from '@/components/ui/button';
import { usePaginatedScheduleSelection } from '@/composables/schedules/usePaginatedScheduleSelection';
import type { AppPageProps } from '@/types/index';
import type { ClinicScheduleStatus, OpenClinicScheduleClinic, OpenClinicSchedulePeriodOption, OpenClinicScheduleResponsibleOption, OpenClinicScheduleRow, OpenClinicSchedulesFilters } from '@/types/schedule/openClinicSchedules';
import { formatChairLimit, formatDateBr, formatTimeRange } from '@/src/utils/formatters';
import { Link, router, usePage } from '@inertiajs/vue3';
import type { ColDef, GridState, SortChangedEvent } from 'ag-grid-community';
import { AgGridVue } from 'ag-grid-vue3';
import { ArrowLeft, Pencil, X } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import OpenClinicScheduleCard from './components/OpenClinicScheduleCard.vue';

const emit = defineEmits<{
    (e: 'create', clinicId: number, periodId: number | null): void;
    (e: 'edit', slot: OpenClinicScheduleRow): void;
    (e: 'remove', slot: OpenClinicScheduleRow): void;
    (e: 'removeMultiple', slots: OpenClinicScheduleRow[]): void;
    (e: 'editMultiple', slots: OpenClinicScheduleRow[]): void;
    (e: 'addStudents', slots: OpenClinicScheduleRow[]): void;
}>();

const sortableColumns = ['date', 'start_time', 'responsible_names', 'available_slots'] as const;
type SortField = (typeof sortableColumns)[number] | 'created_at' | 'end_time' | 'period_label' | 'is_enrolled';
type SortDir = 'asc' | 'desc';

interface PaginatedSlots {
    data: OpenClinicScheduleRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

type OpenClinicSchedulesPage = AppPageProps<{
    clinic: OpenClinicScheduleClinic;
    periods: OpenClinicSchedulePeriodOption[];
    slots: PaginatedSlots;
    responsible: OpenClinicScheduleResponsibleOption[];
    filters: OpenClinicSchedulesFilters & { sort_field: SortField; sort_dir: SortDir };
    canViewClosedSchedules: boolean;
}>;

const page = usePage<OpenClinicSchedulesPage>();

const clinic = computed(() => page.props.clinic);
const periods = computed(() => page.props.periods);
const filters = computed(() => page.props.filters);

const slots = ref<OpenClinicScheduleRow[]>([]);

const {
    selectedRows,
    isSlotSelected,
    canSelectSlot,
    isGridRowSelectable,
    getRowId,
    onSelectionChanged,
    restoreGridSelection,
    toggleCardSelection,
    clearSelection,
} = usePaginatedScheduleSelection(slots);

const isLoading = ref(false);
const isUpdatingFromServer = ref(false);

const pageNumber = ref(1);
const perPage = ref(10);
const total = ref(0);
const totalPages = ref(0);

const initialGridState = computed<GridState>(() => {
    const { sort_field, sort_dir } = filters.value;

    return {
        partialColumnState: true,
        sort: {
            sortModel: sortableColumns.some((field) => field === sort_field)
                ? [{ colId: sort_field, sort: sort_dir }]
                : [],
        },
    };
});

const form = reactive({
    period_id: null as number | null,
    date: '' as string,
    schedule_status: 'open' as ClinicScheduleStatus,
});

const hasPeriodSelected = computed(() => !!form.period_id);
const isClosed = computed(() => form.schedule_status === 'closed');
const scheduleStatuses = [
    { value: 'open', label: 'Abertas' },
    { value: 'closed', label: 'Encerradas' },
] as const;

watch(
    () => [page.props.slots, filters.value.sort_field, filters.value.sort_dir] as const,
    ([value, sortField, sortDir], previous) => {
        if (
            previous &&
            value.current_page === previous[0].current_page &&
            sortField === previous[1] &&
            sortDir === previous[2]
        ) {
            clearSelection();
        }

        slots.value = [...value.data];

        pageNumber.value = value.current_page;
        perPage.value = value.per_page;
        total.value = value.total;
        totalPages.value = value.last_page;
    },
    {
        immediate: true,
    },
);

watch(
    filters,
    (next) => {
        isUpdatingFromServer.value = true;

        form.period_id = next?.period_id ?? null;
        form.date = next?.date ?? '';
        form.schedule_status = next?.schedule_status ?? 'open';

        setTimeout(() => {
            isUpdatingFromServer.value = false;
        }, 0);
    },
    {
        deep: true,
        immediate: true,
    },
);

const periodOptions = computed(() =>
    periods.value.map((period) => ({
        label: period.label,
        value: period.id,
    })),
);

watch([() => clinic.value.id, () => form.period_id, () => form.date, () => form.schedule_status], clearSelection);

function applyFilters(sortField = filters.value.sort_field, sortDir = filters.value.sort_dir): void {
    isLoading.value = true;

    router.get(
        `/schedules/open-clinics/${clinic.value.id}`,
        {
            page: pageNumber.value,
            per_page: perPage.value,
            sort_field: sortField,
            sort_dir: sortDir,
            period_id: form.period_id
                ? Number(form.period_id)
                : undefined,
            date: form.date || undefined,
            schedule_status: form.schedule_status,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
}

function onSortChanged({ api, source }: SortChangedEvent<OpenClinicScheduleRow>): void {
    if (source !== 'uiColumnSorted' || isLoading.value || api.isDestroyed()) return;

    const column = api.getColumnState().find(({ sort }) => sort);
    const sortField = sortableColumns.find((field) => field === column?.colId);

    if (!sortField || !column?.sort) return;

    pageNumber.value = 1;
    applyFilters(sortField, column.sort);
}

watch(
    () => [form.period_id, form.date, form.schedule_status] as const,
    ([, , status], [, , previousStatus]) => {
        if (isUpdatingFromServer.value) {
            return;
        }

        pageNumber.value = 1;

        if (status !== previousStatus) {
            applyFilters('date', status === 'closed' ? 'desc' : 'asc');
        } else {
            applyFilters();
        }
    },
);

function clearFilters(): void {
    form.period_id = null;
    form.date = '';
}

function selectScheduleStatus(status: ClinicScheduleStatus): void {
    if (form.schedule_status === status) return;

    form.schedule_status = status;
    clearFilters();
}

function goToPage(page: number): void {
    if (isLoading.value || page === pageNumber.value || page < 1 || page > totalPages.value) {
        return;
    }

    pageNumber.value = page;

    applyFilters();
}

const fromTo = computed(() => {
    const pagination = page.props.slots;

    if (!pagination.total) {
        return '0';
    }

    return `${pagination.from}-${pagination.to} de ${pagination.total}`;
});

const columnDefs: ColDef<OpenClinicScheduleRow>[] = [
    {
        headerCheckboxSelection: true,
        checkboxSelection: true,
        width: 50,
        pinned: 'left',
        resizable: false,
        suppressSizeToFit: true,
        headerCheckboxSelectionFilteredOnly: true,
    },

    {
        headerName: 'Data',
        field: 'date',
        width: 112,
        minWidth: 90,
        sortable: true,
        filter: false,
        valueFormatter: (params: { value: string }) =>
            formatDateBr(params.value),
    },

    {
        headerName: 'Horário',
        field: 'start_time',
        width: 130,
        minWidth: 105,
        sortable: true,
        filter: false,
        valueFormatter: (
            params: {
                data?: OpenClinicScheduleRow;
            },
        ) =>
            params.data ? formatTimeRange(params.data.start_time, params.data.end_time) : '',
    },

    {
        headerName: 'Período',
        field: 'period_label',
        width: 230,
        minWidth: 155,
        filter: false,
    },

    {
        headerName: 'Responsável',
        field: 'responsible_names',
        width: 180,
        minWidth: 105,
        sortable: true,
        filter: false,
        valueFormatter: (params: { value?: string[] | null }) =>
            params.value?.join(', ') || '—',
    },

    {
        headerName: 'Vagas',
        field: 'available_slots',
        width: 180,
        minWidth: 176,
        valueFormatter: ({ value }: { value: number | null }) => formatChairLimit(value),
        sortable: true,
        filter: false,
    },

    {
        headerName: 'Ações',
        colId: 'actions',
        width: 110,
        resizable: false,
        suppressSizeToFit: true,
        sortable: false,
        filter: false,
        cellClass: 'cell-center',
        cellRenderer: OpenClinicSchedulesActionsButtons,
        cellRendererParams: {
            onEdit: (row: OpenClinicScheduleRow) =>
                emit('edit', row),

            onRemove: (row: OpenClinicScheduleRow) =>
                emit('remove', row),

            onAddStudents: (rows: OpenClinicScheduleRow[]) =>
                emit('addStudents', rows),
        },
    },
];

const defaultColDef: ColDef<OpenClinicScheduleRow> = {
    resizable: true,
    sortable: false,
    sortingOrder: ['asc', 'desc'],
    comparator: () => 0,
};
</script>

<template>
    <div class="p-6">
        <div
            class="mb-6 flex flex-col gap-4 border-b border-gray-200 pb-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-xl font-semibold tracking-tight text-gray-900"
                >
                    {{ isClosed ? 'Agendas encerradas da clínica' : 'Agendas abertas da clínica' }}
                </h1>

                <p class="text-sm text-gray-500">
                    {{ clinic.name }}
                </p>
            </div>

            <div
                class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:justify-end"
            >
                <CreateButton
                    v-if="hasPeriodSelected && !isClosed"
                    label="Cadastrar Agenda"
                    icon="Plus"
                    :disabled="!form.period_id"
                    class="w-full sm:w-auto"
                    @click="
                        emit(
                            'create',
                            clinic.id,
                            form.period_id,
                        )
                    "
                />

                <Link
                    href="/schedules/open-clinics"
                    class="w-full sm:w-auto"
                >
                    <Button
                        variant="outline"
                        class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-2 sm:w-auto"
                    >
                        <ArrowLeft
                            class="h-4 w-4 shrink-0"
                        />

                        <span>
                            Voltar para clínicas
                        </span>
                    </Button>
                </Link>
            </div>
        </div>

        <div
            v-if="page.props.canViewClosedSchedules"
            class="mb-4 inline-flex gap-1 rounded-full bg-gray-100 p-1"
            role="group"
            aria-label="Situação das agendas"
        >
            <button
                v-for="status in scheduleStatuses"
                :key="status.value"
                type="button"
                class="cursor-pointer rounded-full px-4 py-2 text-sm font-medium"
                :class="form.schedule_status === status.value ? 'bg-white text-gray-900 shadow' : 'text-gray-500 hover:text-gray-900'"
                :aria-pressed="form.schedule_status === status.value"
                @click="selectScheduleStatus(status.value)"
            >
                {{ status.label }}
            </button>
        </div>

        <div
            class="mb-6 grid items-end gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-4"
        >
            <div class="sm:col-span-2">
                <AppMultiselect
                    id="period_id"
                    v-model="form.period_id"
                    :options="periodOptions"
                    period-search
                    field-label="Período"
                    label="label"
                    value-prop="value"
                    :searchable="true"
                    :close-on-select="true"
                    :can-clear="true"
                    :append-to-body="true"
                    placeholder="Todos os períodos"
                />
            </div>

            <div>
                <BaseInput
                    id="date"
                    v-model="form.date"
                    label="Data"
                    type="date"
                />
            </div>

            <div class="flex h-full items-end">
                <Button
                    variant="outline"
                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border-gray-200 bg-white text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 active:scale-[0.98]"
                    @click="clearFilters"
                >
                    <X class="h-4 w-4" />
                    Limpar
                </Button>
            </div>
        </div>

        <div
            v-if="!hasPeriodSelected && !isClosed"
            class="rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
        >
            Selecione um período e filtre para visualizar as datas de agendas abertas.
        </div>

        <div
            v-else-if="!slots.length"
            class="rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
        >
            {{ isClosed ? 'Nenhuma agenda encerrada encontrada.' : 'Nenhuma agenda encontrada para o período selecionado.' }}
        </div>

        <div
            v-else-if="!isLoading"
            class="overflow-x-auto"
        >
            <div class="relative hidden w-full md:block">
                <div
                    v-if="selectedRows.length"
                    class="mb-4 flex justify-end gap-2"
                >
                    <Button
                        variant="outline"
                        @click="
                            emit(
                                'editMultiple',
                                selectedRows,
                            )
                        "
                    >
                        <Pencil class="h-4 w-4" />

                        Editar selecionados
                        ({{ selectedRows.length }})
                    </Button>

                    <DeleteButton
                        :loading="isLoading"
                        :label="`Excluir selecionados (${selectedRows.length})`"
                        @click="
                            emit(
                                'removeMultiple',
                                selectedRows,
                            )
                        "
                    />
                </div>

                <AgGridVue
                    class="ag-theme-alpine h-[500px] w-full"
                    :rowData="slots"
                    :columnDefs="columnDefs"
                    :defaultColDef="defaultColDef"
                    :auto-size-strategy="{ type: 'fitGridWidth' }"
                    col-resize-default="shift"
                    :initialState="initialGridState"
                    :suppressMultiSort="true"
                    :getRowId="getRowId"
                    :isRowSelectable="isGridRowSelectable"
                    :components="{
                        OpenClinicSchedulesActionsButtons,
                    }"
                    rowSelection="multiple"
                    :rowMultiSelectWithClick="false"
                    :suppressRowClickSelection="true"
                    @selection-changed="onSelectionChanged"
                    @sort-changed="onSortChanged"
                    @grid-ready="restoreGridSelection"
                    @grid-size-changed="({ api, clientWidth }) => clientWidth > 0 && api.sizeColumnsToFit()"
                    @row-data-updated="restoreGridSelection"
                />
            </div>

            <div class="space-y-3 md:hidden">
                <div
                    v-if="selectedRows.length"
                    class="flex flex-col gap-2"
                >
                    <Button
                        variant="outline"
                        class="w-full"
                        @click="
                            emit(
                                'editMultiple',
                                selectedRows,
                            )
                        "
                    >
                        <Pencil class="h-4 w-4" />

                        Editar selecionados
                        ({{ selectedRows.length }})
                    </Button>

                    <DeleteButton
                        :loading="isLoading"
                        :label="`Excluir selecionados (${selectedRows.length})`"
                        class="w-full"
                        @click="
                            emit(
                                'removeMultiple',
                                selectedRows,
                            )
                        "
                    />
                </div>

                <OpenClinicScheduleCard
                    v-for="slot in slots"
                    :key="slot.id"
                    :schedule-slot="slot"
                    :selected="isSlotSelected(slot)"
                    :selectable="canSelectSlot(slot)"
                    @select="toggleCardSelection(slot)"
                    @edit="emit('edit', $event)"
                    @remove="emit('remove', $event)"
                    @add-students="emit('addStudents', [$event])"
                />
            </div>
        </div>

        <div
            v-else
            class="flex flex-col items-center justify-center gap-2 rounded border border-gray-200 bg-gray-50 p-6 text-center text-sm text-gray-600"
        >
            <LoadingSpinner
                v-if="isLoading"
                class="h-5 w-5"
            />

            <span>
                Carregando agendas...
            </span>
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
                    :disabled="pageNumber <= 1"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="goToPage(pageNumber - 1)"
                >
                    Anterior
                </button>

                <template
                    v-for="p in totalPages"
                    :key="p"
                >
                    <button
                        v-if="
                            p === 1 ||
                            p === totalPages ||
                            (p >= pageNumber - 2 &&
                                p <= pageNumber + 2)
                        "
                        type="button"
                        :class="[
                            'rounded-md px-3 py-1.5 text-sm transition',
                            p === pageNumber
                                ? 'bg-sky-600 text-white shadow'
                                : 'text-gray-600 hover:bg-gray-100',
                        ]"
                        @click="goToPage(p)"
                    >
                        {{ p }}
                    </button>

                    <span
                        v-else-if="
                            p === pageNumber - 3 ||
                            p === pageNumber + 3
                        "
                        class="px-1"
                    >
                        …
                    </span>
                </template>

                <button
                    type="button"
                    :disabled="pageNumber >= totalPages"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="goToPage(pageNumber + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>
    </div>
</template>
