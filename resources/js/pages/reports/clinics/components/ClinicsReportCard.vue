<script setup lang="ts">
import { formatDateBr } from '@/src/utils/formatters';
import type { ClinicReport } from '@/types/clinics-report/clinicsReport';
import StatusBadge from '@/components/badges/StatusBadge.vue';

defineProps<{
    clinic: ClinicReport;
}>();
</script>

<template>
    <div
        class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3
                    class="truncate text-sm font-semibold text-gray-900"
                >
                    {{ clinic.name }}
                </h3>

                <p class="mt-1 text-xs text-gray-500">
                    Cadastro:
                    {{
                        clinic.created_at
                            ? formatDateBr(clinic.created_at)
                            : '—'
                    }}
                </p>
            </div>

            <StatusBadge
                :params="{ value: clinic.active ? 'Ativa' : 'Inativa' }"
            />
        </div>

        <div
            class="mt-4 grid grid-cols-2 gap-3 border-t border-gray-100 pt-4"
        >
            <div>
                <p class="text-xs text-gray-500">
                    Horários
                </p>

                <p class="mt-1 text-lg font-semibold text-gray-900">
                    {{ clinic.schedule_slots_count }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">
                    Vagas
                </p>

                <p class="mt-1 text-lg font-semibold text-gray-900">
                    {{ clinic.available_slots_sum ?? 0 }}
                </p>
            </div>
        </div>
    </div>
</template>