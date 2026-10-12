<script setup lang="ts">
import { computed, inject } from 'vue';
import { CalendarDays, CheckCircle2, Clock3, Users } from 'lucide-vue-next';
import { StudentDashboardKey } from '@/keys/dashboards/student/dashboard';

const dashboard = inject(StudentDashboardKey);

if (!dashboard) {
    throw new Error('StudentDashboardKey não foi fornecido.');
}

const summary = computed(() => dashboard.dashboard.value?.summary);
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Próximos dias de clínica
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.upcoming_clinic_days ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600"
                >
                    <CalendarDays class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Recorte: próximos 30 dias
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Próximos atendimentos
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.upcoming_appointments ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600"
                >
                    <Clock3 class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Recorte: próximos 30 dias
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Meus pacientes
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.patients ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                >
                    <Users class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Recorte: todos os vínculos
            </p>
        </div>

        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Atendimentos concluídos
                    </p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ summary?.completed_appointments ?? 0 }}
                    </p>
                </div>

                <div
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600"
                >
                    <CheckCircle2 class="h-5 w-5" />
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400">
                Recorte: histórico completo
            </p>
        </div>
    </div>
</template>
