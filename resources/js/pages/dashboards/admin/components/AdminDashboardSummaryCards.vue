<script setup lang="ts">
import { computed, inject } from 'vue';
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

const dashboard = inject(AdminDashboardKey);

if (!dashboard) {
    throw new Error(
        'AdminDashboardKey não foi fornecido.',
    );
}

const summary = computed(() => {
    return dashboard.dashboard.value?.summary;
});

const comparison = computed(() => {
    return dashboard.dashboard.value?.comparison;
});

function calculatePercentage(current: number, previous: number): number | null 
{
    if (previous === 0) {
        return current > 0 ? null : 0;
    }

    return Math.round(
        ((current - previous) / previous) * 100,
    );
}

function getPercentage(current: number, previous: number): number | null 
{
    return calculatePercentage(current, previous);
}

function getComparisonText(current: number, previous: number): string 
{
    const percentage = getPercentage(current, previous);

    if (percentage === null) {
        return 'Sem dados no período anterior';
    }

    if (percentage === 0) {
        return 'Mesmo resultado do período anterior';
    }

    return `${Math.abs(percentage)}% ${
        percentage > 0 ? 'acima' : 'abaixo'
    } do período anterior`;
}
</script>

<template>
    <div
        v-if="summary"
        class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
    >
        <div
            class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm transition-all duration-200 hover:border-blue-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">
                    Novos estudantes
                </span>

                <div class="rounded-lg bg-blue-100 p-2">
                    <i class="pi pi-users text-blue-600" />
                </div>
            </div>

            <h2 class="mt-4 text-3xl font-bold text-blue-700">
                {{ summary.new_students }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Estudantes cadastrados no período
            </p>

            <p v-if="comparison" class="mt-3 text-xs text-slate-500">
                {{ getComparisonText(
                    summary.new_students,
                    comparison.new_students,
                ) }}
            </p>
        </div>

        <div
            class="rounded-xl border border-green-200 bg-white p-5 shadow-sm transition-all duration-200 hover:border-green-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">
                    Novos pacientes
                </span>

                <div class="rounded-lg bg-green-100 p-2">
                    <i class="pi pi-user-plus text-green-700" />
                </div>
            </div>

            <h2 class="mt-4 text-3xl font-bold text-green-700">
                {{ summary.new_patients }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Pacientes cadastrados no período
            </p>

            <p v-if="comparison" class="mt-3 text-xs text-slate-500">
                {{ getComparisonText(
                    summary.new_patients,
                    comparison.new_patients,
                ) }}
            </p>
        </div>

        <div
            class="rounded-xl border border-sky-200 bg-white p-5 shadow-sm transition-all duration-200 hover:border-sky-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">
                    Atendimentos
                </span>

                <div class="rounded-lg bg-sky-100 p-2">
                    <i class="pi pi-calendar text-sky-700" />
                </div>
            </div>

            <h2 class="mt-4 text-3xl font-bold text-sky-700">
                {{ summary.appointments }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Atendimentos concluídos no período
            </p>

            <p v-if="comparison" class="mt-3 text-xs text-slate-500">
                {{ getComparisonText(
                    summary.appointments,
                    comparison.appointments,
                ) }}
            </p>
        </div>

        <div
            class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm transition-all duration-200 hover:border-amber-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-slate-500">
                    Colaboradores
                </span>

                <div class="rounded-lg bg-amber-100 p-2">
                    <i class="pi pi-id-card text-amber-700" />
                </div>
            </div>

            <h2 class="mt-4 text-3xl font-bold text-amber-700">
                {{ summary.employees }}
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Colaboradores cadastrados no período
            </p>

            <p v-if="comparison" class="mt-3 text-xs text-slate-500">
                {{ getComparisonText(
                    summary.employees,
                    comparison.employees,
                ) }}
            </p>
        </div>
    </div>
</template>
