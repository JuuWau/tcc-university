<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import {
    formatPeriodLabel,
    type PeriodLabelSource,
} from '@/src/utils/formatters';
import { computed, ref, useTemplateRef } from 'vue';

const props = withDefaults(
    defineProps<{
        periods: (PeriodLabelSource & { id: number })[];
        fieldLabel?: string;
        placeholder?: string;
        required?: boolean;
        error?: string;
    }>(),
    {
        fieldLabel: 'Período',
        placeholder: 'Selecione o período',
    },
);

const period = defineModel<number | null>({ required: true });
const calendarYear = ref<number | null>(null);
const periodField = useTemplateRef<HTMLDivElement>('periodField');

const yearOptions = computed(() =>
    [...new Set(props.periods.map((item) => Number(item.calendar_year)))]
        .sort((a, b) => b - a)
        .map((year) => ({ label: String(year), value: year })),
);

const periodOptions = computed(() =>
    props.periods
        .filter(
            (item) =>
                calendarYear.value === null ||
                Number(item.calendar_year) === calendarYear.value,
        )
        .map((item) => ({ label: formatPeriodLabel(item), value: item.id })),
);

function selectYear(year: number | null) {
    calendarYear.value = year;

    if (
        period.value !== null &&
        !periodOptions.value.some((item) => item.value === period.value)
    ) {
        period.value = null;
    }
}

function focus() {
    periodField.value
        ?.querySelector<HTMLInputElement>('input[role="combobox"]')
        ?.focus();
}

defineExpose({ focus });
</script>

<template>
    <AppMultiselect
        :model-value="calendarYear"
        :options="yearOptions"
        field-label="Ano calendário"
        :aria="{ 'aria-label': 'Ano calendário' }"
        placeholder="Todos os anos"
        :searchable="true"
        :can-clear="true"
        :append-to-body="true"
        @update:model-value="selectYear"
    />

    <div ref="periodField">
        <AppMultiselect
            v-model="period"
            :options="periodOptions"
            period-search
            :field-label="fieldLabel"
            :aria="{ 'aria-label': fieldLabel }"
            :placeholder="placeholder"
            :searchable="true"
            :close-on-select="true"
            :can-clear="true"
            :append-to-body="true"
            :required="required"
            :error="error"
        />
    </div>
</template>
