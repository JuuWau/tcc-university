<script setup lang="ts">
import { computed, inject } from 'vue';
import { Building2, CalendarDays } from 'lucide-vue-next';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';

const dashboard = inject(ProfessorDashboardKey);

if (!dashboard) {
    throw new Error('ProfessorDashboardKey não foi fornecido.');
}

const summary = computed(() => dashboard.dashboard.value?.summary);
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Clínicas de hoje
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.clinics_today ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600"
                >
                    <Building2 class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Sessões distintas previstas para hoje
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Pacientes agendados
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.appointments_today ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600"
                >
                    <CalendarDays class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Atendimentos válidos de hoje
            </p>
        </div>
    </div>
</template>
