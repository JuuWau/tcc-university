<script setup lang="ts">
import { Search, X } from 'lucide-vue-next';
import { inject } from 'vue';
import AppMultiselect from '@/components/AppMultiselect.vue';
import Button from '@/components/ui/button/Button.vue';
import { ReceptionistDashboardAppointmentsFilterKey } from '@/keys/dashboards/receptionist/appointmentsFilter';
import { ReceptionistDashboardKey } from '@/keys/dashboards/receptionist/dashboard';

const dashboard = inject(ReceptionistDashboardKey);

const appointmentsFilter = inject(ReceptionistDashboardAppointmentsFilterKey);

if (!dashboard) {
    throw new Error(
        'ReceptionistDashboardAppointmentsFilters: ReceptionistDashboardKey não foi encontrado.',
    );
}

if (!appointmentsFilter) {
    throw new Error(
        'ReceptionistDashboardAppointmentsFilters: ReceptionistDashboardAppointmentsFilterKey não foi encontrado.',
    );
}
</script>

<template>
    <div class="space-y-5 p-5">
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
                Pesquisar
            </label>

            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                />

                <input
                    v-model="appointmentsFilter.search.value"
                    type="text"
                    placeholder="Pesquisar paciente ou estudante..."
                    class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pr-3 pl-9 text-sm transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100 focus:outline-none"
                    @input="
                        appointmentsFilter.setSearch(
                            appointmentsFilter.search.value,
                        )
                    "
                />
            </div>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
                Clínica
            </label>

            <AppMultiselect
                v-model="appointmentsFilter.clinicId.value"
                :options="dashboard.clinics.value"
                label="label"
                value-prop="value"
                placeholder="Todas as clínicas"
                :searchable="true"
                :can-clear="true"
                :append-to-body="true"
                @update:modelValue="
                    appointmentsFilter.setClinicFilter(
                        $event ? Number($event) : null,
                    )
                "
            />
        </div>

        <div>
        <label class="mb-2 block text-sm font-medium text-gray-700">
                Período
        </label>

        <AppMultiselect
                v-model="appointmentsFilter.periodId.value"
                :options="dashboard.periods.value"
                period-search
                label="label"
                value-prop="value"
                placeholder="Todos os períodos"
                :searchable="true"
                :can-clear="true"
                :append-to-body="true"
                @update:modelValue="
                appointmentsFilter.setPeriodFilter(
                        $event ? Number($event) : null,
                )
                "
        />
        </div>

        <div
            class="flex flex-col gap-2 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end"
        >
            <Button
                variant="outline"
                type="button"
                class="cursor-pointer gap-2"
                @click="appointmentsFilter.clearFilters()"
            >
                <X class="h-4 w-4" />
                Limpar filtros
            </Button>
        </div>
    </div>
</template>
