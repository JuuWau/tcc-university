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

export function usePaginatedScheduleSelection<Slot extends { id: number; date: string }>(
    pageSlots: Ref<Slot[]>,
    options: {
        isEligible?: (slot: Slot) => boolean;
        gridLimitsSelectionToOnePerDate?: boolean;
    } = {},
) {
    const { isEligible = () => true, gridLimitsSelectionToOnePerDate = true } = options;
    const selected = shallowRef(new Map<number, Slot>());
    const selectedRows = computed(() => [...selected.value.values()]);
    const selectedDates = computed(() => new Set(selectedRows.value.map((slot) => slot.date)));
    let gridApi: GridApi<Slot> | undefined;

    function isSlotSelected(slot: Slot): boolean {
        return selected.value.has(slot.id);
    }

    function canSelectSlot(slot: Slot): boolean {
        return isEligible(slot) && (isSlotSelected(slot) || !selectedDates.value.has(slot.date));
    }

    const isGridRowSelectable = computed(() => {
        const ids = selected.value;
        const dates = selectedDates.value;

        return ({ data }: IRowNode<Slot>) => data !== undefined && isEligible(data) && (
            !gridLimitsSelectionToOnePerDate || ids.has(data.id) || !dates.has(data.date)
        );
    });

    function getRowId({ data }: GetRowIdParams<Slot>): string {
        return String(data.id);
    }

    function syncGridSelection(): void {
        if (!gridApi || gridApi.isDestroyed()) return;

        gridApi.forEachNode((node) => {
            if (!node.data) return;

            const checked = isSlotSelected(node.data);
            if (node.isSelected() !== checked) {
                node.setSelected(checked, false, 'api');
            }
        });
    }

    function restoreGridSelection(event: GridReadyEvent<Slot> | RowDataUpdatedEvent<Slot>): void {
        gridApi = event.api;
        syncGridSelection();
    }

    function onSelectionChanged({ api, source }: SelectionChangedEvent<Slot>): void {
        if (!userSelectionSources.has(source) || api.isDestroyed()) return;

        const next = new Map(selected.value);
        const checkedSlots: Slot[] = [];
        api.forEachNode((node) => {
            if (!node.data) return;

            if (node.isSelected() && isEligible(node.data)) {
                checkedSlots.push(node.data);
            } else {
                next.delete(node.data.id);
            }
        });

        const dates = new Set([...next.values()].map((slot) => slot.date));
        for (const slot of checkedSlots) {
            if (!gridLimitsSelectionToOnePerDate || next.has(slot.id) || !dates.has(slot.date)) {
                next.set(slot.id, slot);
                dates.add(slot.date);
            }
        }

        selected.value = next;
        syncGridSelection();
    }

    function toggleCardSelection(slot: Slot): void {
        const next = new Map(selected.value);
        if (next.has(slot.id)) {
            next.delete(slot.id);
        } else if (canSelectSlot(slot)) {
            next.set(slot.id, slot);
        }

        selected.value = next;
        syncGridSelection();
    }

    function clearSelection(): void {
        selected.value = new Map();
        syncGridSelection();
    }

    watch(pageSlots, (slots) => {
        const next = new Map(selected.value);
        for (const slot of slots) {
            if (!next.has(slot.id)) continue;

            if (isEligible(slot)) {
                next.set(slot.id, slot);
            } else {
                next.delete(slot.id);
            }
        }
        selected.value = next;
    });

    return {
        selectedRows,
        isSlotSelected,
        canSelectSlot,
        isGridRowSelectable,
        getRowId,
        onSelectionChanged,
        restoreGridSelection,
        toggleCardSelection,
        clearSelection,
    };
}
