import type {
    GetRowIdParams,
    GridApi,
    GridReadyEvent,
    IRowNode,
    RowDataUpdatedEvent,
    SelectionChangedEvent,
    SelectionEventSourceType,
} from 'ag-grid-community';
import { computed, shallowRef, watch, type Ref } from 'vue';

const userSelectionSources = new Set<SelectionEventSourceType>([
    'checkboxSelected',
    'rowClicked',
    'spaceKey',
    'keyboardSelectAll',
    'uiSelectAll',
    'uiSelectAllFiltered',
    'uiSelectAllCurrentPage',
]);

export function usePaginatedRowSelection<Row extends { id: number }>(
    pageRows: Ref<Row[]>,
    options: {
        isEligible?: (row: Row) => boolean;
        groupBy?: (row: Row) => string;
        gridLimitsSelectionToOnePerGroup?: boolean;
    } = {},
) {
    const {
        isEligible = () => true,
        groupBy,
        gridLimitsSelectionToOnePerGroup = true,
    } = options;
    const selected = shallowRef(new Map<number, Row>());
    const selectedRows = computed(() => [...selected.value.values()]);
    const selectedGroups = computed(
        () => new Set(groupBy ? selectedRows.value.map(groupBy) : []),
    );
    let gridApi: GridApi<Row> | undefined;

    function isRowSelected(row: Row): boolean {
        return selected.value.has(row.id);
    }

    function canSelectRow(row: Row): boolean {
        return (
            isEligible(row) &&
            (!groupBy ||
                isRowSelected(row) ||
                !selectedGroups.value.has(groupBy(row)))
        );
    }

    const isGridRowSelectable = computed(() => {
        if (!groupBy || !gridLimitsSelectionToOnePerGroup) {
            return ({ data }: IRowNode<Row>) =>
                data !== undefined && isEligible(data);
        }

        const ids = selected.value;
        const groups = selectedGroups.value;

        return ({ data }: IRowNode<Row>) =>
            data !== undefined &&
            isEligible(data) &&
            (ids.has(data.id) || !groups.has(groupBy(data)));
    });

    function getRowId({ data }: GetRowIdParams<Row>): string {
        return String(data.id);
    }

    function syncGridSelection(): void {
        if (!gridApi || gridApi.isDestroyed()) return;

        gridApi.forEachNode((node) => {
            if (!node.data) return;

            const checked = isRowSelected(node.data);
            if (node.isSelected() !== checked) {
                node.setSelected(checked, false, 'api');
            }
        });
    }

    function restoreGridSelection(
        event: GridReadyEvent<Row> | RowDataUpdatedEvent<Row>,
    ): void {
        gridApi = event.api;
        syncGridSelection();
    }

    function onSelectionChanged({
        api,
        source,
    }: SelectionChangedEvent<Row>): void {
        if (!userSelectionSources.has(source) || api.isDestroyed()) return;

        const next = new Map(selected.value);
        const checkedRows: Row[] = [];
        api.forEachNode((node) => {
            if (!node.data) return;

            if (node.isSelected() && isEligible(node.data)) {
                checkedRows.push(node.data);
            } else {
                next.delete(node.data.id);
            }
        });

        const groups = new Set(groupBy ? [...next.values()].map(groupBy) : []);
        for (const row of checkedRows) {
            const group = groupBy?.(row);
            if (
                group !== undefined &&
                gridLimitsSelectionToOnePerGroup &&
                !next.has(row.id) &&
                groups.has(group)
            ) {
                continue;
            }

            next.set(row.id, row);
            if (group !== undefined) groups.add(group);
        }

        selected.value = next;
        syncGridSelection();
    }

    function toggleCardSelection(row: Row): void {
        const next = new Map(selected.value);
        if (next.has(row.id)) {
            next.delete(row.id);
        } else if (canSelectRow(row)) {
            next.set(row.id, row);
        }

        selected.value = next;
        syncGridSelection();
    }

    function clearSelection(): void {
        selected.value = new Map();
        syncGridSelection();
    }

    watch(pageRows, (rows) => {
        const next = new Map(selected.value);
        for (const row of rows) {
            if (!next.has(row.id)) continue;

            if (isEligible(row)) {
                next.set(row.id, row);
            } else {
                next.delete(row.id);
            }
        }
        selected.value = next;
    });

    return {
        selectedRows,
        isRowSelected,
        canSelectRow,
        isGridRowSelectable,
        getRowId,
        onSelectionChanged,
        restoreGridSelection,
        toggleCardSelection,
        clearSelection,
    };
}
