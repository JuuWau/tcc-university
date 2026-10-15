<script setup lang="ts">
import { formatPeriodLabel } from '@/src/utils/formatters';
import ActionsButtons from '@/components/buttons/ActionsButtons.vue';
import type { Period } from '@/types/period';

defineProps<{
    period: Period;
}>();

const emit = defineEmits<{
    edit: [period: Period];
    delete: [period: Period];
}>();
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 space-y-1">
                <p class="text-xs text-gray-500">Período</p>

                <p class="text-sm font-medium text-gray-900">
                    {{ formatPeriodLabel(period) }}
                </p>
            </div>

            <ActionsButtons
                :params="{
                    data: period,
                    onEdit: (selectedPeriod) => emit('edit', selectedPeriod),
                    onDelete: (selectedPeriod) =>
                        emit('delete', selectedPeriod),
                }"
            />
        </div>
    </div>
</template>
