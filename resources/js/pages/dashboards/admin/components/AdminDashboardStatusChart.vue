<script setup lang="ts">
import { computed, inject } from 'vue';
import {Chart as ChartJS, ArcElement, Tooltip, Legend} from 'chart.js';
import { Doughnut } from 'vue-chartjs';
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

ChartJS.register(
    ArcElement,
    Tooltip,
    Legend,
);

const dashboard = inject(AdminDashboardKey);

if (!dashboard) {
    throw new Error(
        'AdminDashboardKey não foi fornecido.',
    );
}

const statusLabels: Record<string, string> = {
    scheduled: 'Agendado',
    confirmed: 'Confirmado',
    completed: 'Concluído',
    canceled: 'Cancelado',
    no_show: 'Não compareceu',
    rescheduled: 'Remarcado',
};

const chartData = computed(() => {
    const statuses =
        dashboard.dashboard.value?.appointments_by_status ?? [];

    return {
        labels: statuses.map(
            (item) => statusLabels[item.status] ?? item.status,
        ),
        datasets: [
            {
                data: statuses.map((item) => item.total),
                backgroundColor: [
                    '#bae6fd',
                    '#bbf7d0',
                    '#5eead4',
                    '#fecaca',
                    '#cbd5e1',
                    '#fcd34d',
                ],
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6,
            },
        ],
    };
});

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: {
            position: 'bottom' as const,
            labels: {
                padding: 16,
                usePointStyle: true,
            },
        },
    },
};
</script>

<template>
    <div
        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
    >
        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-900">
                Atendimentos por status
            </h2>

            <p class="text-sm text-gray-500">
                Distribuição dos atendimentos no período.
            </p>
        </div>

        <div class="mx-auto h-80 max-w-md">
            <Doughnut
                :data="chartData"
                :options="chartOptions"
            />
        </div>
    </div>
</template>