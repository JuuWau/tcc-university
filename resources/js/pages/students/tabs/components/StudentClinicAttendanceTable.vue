<script setup lang="ts">
import TablePagination from '@/components/TablePagination.vue';
import { formatDateBr } from '@/src/utils/formatters';
import type { PaginationMeta } from '@/types/pagination';
import type { StudentClinicAttendanceRow } from '@/types/student/studentClinicAttendance';

defineProps<{
    rows: StudentClinicAttendanceRow[];
    pagination: PaginationMeta | null;
    loading: boolean;
    error: boolean;
}>();

const emit = defineEmits<{
    'change-page': [page: number];
}>();

const percentage = new Intl.NumberFormat('pt-BR', {
    style: 'percent',
    maximumFractionDigits: 1,
});
</script>

<template>
    <p v-if="loading" class="mt-6 text-sm text-gray-500" role="status">
        Carregando clínicas…
    </p>
    <p v-else-if="error" class="mt-6 text-sm text-red-600" role="alert">
        Não foi possível carregar as clínicas do estudante.
    </p>
    <p v-else-if="rows.length === 0" class="mt-6 text-sm text-gray-500">
        Nenhuma inscrição em clínica encontrada.
    </p>

    <div v-else class="mt-6 overflow-x-auto rounded-lg border border-gray-200">
        <table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">
                        Clínica e período
                    </th>
                    <th scope="col" class="px-4 py-3 font-semibold">
                        Dias inscritos
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">
                        Presenças
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">
                        Faltas
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">
                        Frequência
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-700">
                <tr
                    v-for="row in rows"
                    :key="row.clinic.id + '-' + row.period.id"
                >
                    <th scope="row" class="px-4 py-3 font-normal">
                        <p class="font-semibold text-gray-900">
                            {{ row.clinic.name }}
                        </p>
                        <p class="mt-1 text-xs text-gray-600">
                            {{ row.period.name
                            }}<span v-if="row.is_current_period"> · Atual</span>
                            <span v-else-if="row.period.ended_on">
                                · Saída em
                                {{ formatDateBr(row.period.ended_on) }}
                            </span>
                        </p>
                        <p
                            v-if="row.period.exit_reason_label"
                            class="mt-1 text-xs text-gray-600"
                        >
                            {{ row.period.exit_reason_label }}
                        </p>
                    </th>
                    <td class="px-4 py-3">
                        <span class="whitespace-nowrap tabular-nums">
                            {{ row.enrolled_days }} de {{ row.open_days }}
                            {{
                                row.open_days === 1
                                    ? 'dia aberto'
                                    : 'dias abertos'
                            }}
                        </span>
                        <span
                            class="mt-1 block text-xs font-medium"
                            :class="
                                row.fully_enrolled
                                    ? 'text-emerald-700'
                                    : 'text-amber-700'
                            "
                        >
                            {{
                                row.fully_enrolled
                                    ? 'Inscrição completa'
                                    : 'Inscrição parcial'
                            }}
                        </span>
                        <p
                            v-if="row.canceled_days_by_period_change > 0"
                            class="mt-1 text-xs text-gray-600"
                        >
                            {{ row.canceled_days_by_period_change }}
                            {{
                                row.canceled_days_by_period_change === 1
                                    ? 'dia com inscrição cancelada pela troca de período'
                                    : 'dias com inscrição cancelada pela troca de período'
                            }}
                        </p>
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ row.attended_days }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ row.missed_days }}
                    </td>
                    <td
                        class="px-4 py-3 text-right whitespace-nowrap tabular-nums"
                    >
                        {{
                            row.attendance_percentage === null
                                ? 'Sem registro'
                                : percentage.format(
                                      row.attendance_percentage / 100,
                                  )
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <TablePagination
        v-if="pagination"
        label="Clínicas e frequência do estudante"
        :pagination="pagination"
        :loading="loading"
        @change-page="emit('change-page', $event)"
    />
</template>
