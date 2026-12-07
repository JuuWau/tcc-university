import { usePaginatedRowSelection } from '@/composables/usePaginatedRowSelection';
import type { Ref } from 'vue';

export function usePaginatedScheduleSelection<
    Slot extends { id: number; date: string },
>(
    pageSlots: Ref<Slot[]>,
    options: {
        isEligible?: (slot: Slot) => boolean;
        gridLimitsSelectionToOnePerDate?: boolean;
    } = {},
) {
    const { isRowSelected, canSelectRow, ...selection } =
        usePaginatedRowSelection(pageSlots, {
            isEligible: options.isEligible,
            groupBy: (slot) => slot.date,
            gridLimitsSelectionToOnePerGroup:
                options.gridLimitsSelectionToOnePerDate,
        });

    return {
        ...selection,
        isSlotSelected: isRowSelected,
        canSelectSlot: canSelectRow,
    };
}
