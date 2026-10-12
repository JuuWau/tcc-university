<script setup lang="ts">
import { computed, inject } from 'vue';
import { CalendarDays, Check, CircleCheck, Clock3, List} from 'lucide-vue-next';
import { ReceptionistDashboardKey } from '@/keys/dashboards/receptionist/dashboard';
import { ReceptionistDashboardAppointmentsFilterKey } from '@/keys/dashboards/receptionist/appointmentsFilter';

const dashboard = inject(ReceptionistDashboardKey);

const appointmentsFilter = inject(
    ReceptionistDashboardAppointmentsFilterKey
);

if (!dashboard) {
    throw new Error('ReceptionistDashboardKey não foi fornecido.');
}

if (!appointmentsFilter) {
    throw new Error(
        'ReceptionistDashboardAppointmentsFilterKey não foi fornecido.'
    );
}

const summary = computed(() => dashboard.dashboard.value?.summary);

function selectStatus(status: string | null) {
    appointmentsFilter.setStatusFilter(status);
}
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <button
            type="button"
            class="group rounded-xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
            :class="
                appointmentsFilter.statusFilter.value === null
                    ? 'border-primary-500 ring-2 ring-primary-100'
                    : 'border-gray-200'
            "
            @click="selectStatus(null)"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Todos hoje
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.appointments ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-50 text-gray-600"
                >
                    <List class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Todos os atendimentos
            </p>
        </button>

        <button
            type="button"
            class="group rounded-xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
            :class="
                appointmentsFilter.statusFilter.value === 'scheduled'
                    ? 'border-sky-500 ring-2 ring-sky-100'
                    : 'border-gray-200'
            "
            @click="selectStatus('scheduled')"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Agendados
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.scheduled ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600"
                >
                    <CalendarDays class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Atendimentos agendados
            </p>
        </button>

        <button
            type="button"
            class="group rounded-xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
            :class="
                appointmentsFilter.statusFilter.value === 'confirmed'
                    ? 'border-green-500 ring-2 ring-green-100'
                    : 'border-gray-200'
            "
            @click="selectStatus('confirmed')"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Confirmados
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.confirmed ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-50 text-green-600"
                >
                    <Check class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Atendimentos confirmados
            </p>
        </button>

        <button
            type="button"
            class="group rounded-xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
            :class="
                appointmentsFilter.statusFilter.value === 'waiting'
                    ? 'border-amber-500 ring-2 ring-amber-100'
                    : 'border-gray-200'
            "
            @click="selectStatus('waiting')"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Aguardando
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.waiting ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600"
                >
                    <Clock3 class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Aguardando atendimento
            </p>
        </button>

        <button
            type="button"
            class="group rounded-xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
            :class="
                appointmentsFilter.statusFilter.value === 'completed'
                    ? 'border-teal-500 ring-2 ring-teal-100'
                    : 'border-gray-200'
            "
            @click="selectStatus('completed')"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Concluídos
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.completed ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600"
                >
                    <CircleCheck class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Atendimentos concluídos
            </p>
        </button>
    </div>
</template>
