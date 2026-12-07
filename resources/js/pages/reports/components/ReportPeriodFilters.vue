<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import type { AppPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, useId, watch } from 'vue';

type PeriodOption = { value: number; label: string };

const periodId = defineModel<number | null>({ required: true });
const calendarYear = defineModel<number | null>('year', { required: true });

const page = usePage<AppPageProps<{ filters: { calendar_years: number[] } }>>();
const yearOptions = computed(() =>
    (page.props.filters?.calendar_years ?? []).map((year) => ({
        value: year,
        label: String(year),
    })),
);
const periods = ref<PeriodOption[]>([]);
const loading = ref(false);
const failed = ref(false);
const retryCount = ref(0);
const id = useId();

function selectYear(year: number | null) {
    if (year === calendarYear.value) return;

    calendarYear.value = year;

    if (periodId.value !== null) {
        periodId.value = null;
    }
}

watch(
    [calendarYear, retryCount],
    async ([year], _, onCleanup) => {
        periods.value = [];
        failed.value = false;
        loading.value = year !== null;

        if (year === null) return;

        const request = new AbortController();
        onCleanup(() => request.abort());

        try {
            const { data } = await axios.get<{ data: PeriodOption[] }>(
                '/periods/options',
                { params: { calendar_year: year }, signal: request.signal },
            );

            if (!request.signal.aborted) periods.value = data.data;
        } catch {
            if (!request.signal.aborted) failed.value = true;
        } finally {
            if (!request.signal.aborted) loading.value = false;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div>
        <label
            :for="`${id}-year`"
            class="mb-2 block text-sm font-medium text-gray-700"
        >
            Ano calendário
        </label>

        <AppMultiselect
            :id="`${id}-year`"
            :model-value="calendarYear"
            :options="yearOptions"
            placeholder="Selecione um ano"
            :searchable="true"
            :can-clear="true"
            :append-to-body="true"
            @update:model-value="selectYear"
        />
    </div>

    <div>
        <label
            :for="`${id}-period`"
            class="mb-2 block text-sm font-medium text-gray-700"
        >
            Período acadêmico
        </label>

        <AppMultiselect
            :id="`${id}-period`"
            v-model="periodId"
            :options="periods"
            period-search
            :placeholder="
                calendarYear === null
                    ? 'Selecione o ano calendário primeiro'
                    : 'Sem filtro de período'
            "
            :disabled="calendarYear === null || loading || failed"
            :loading="loading"
            :searchable="true"
            :can-clear="true"
            :append-to-body="true"
        />

        <p v-if="failed" role="alert" class="mt-1 text-sm text-red-600">
            Não foi possível carregar os períodos.
            <button
                type="button"
                class="cursor-pointer underline"
                @click="retryCount++"
            >
                Tentar novamente
            </button>
        </p>
    </div>
</template>
