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
    waiting: 'Aguardando',
    completed: 'Concluído',
    canceled: 'Cancelado',
    no_show: 'Não compareceu',
    rescheduled: 'Remarcado',
};

const statusColors: Record<string, string> = {
    scheduled: '#bae6fd',
    confirmed: '#bbf7d0',
    waiting: '#fde68a',
    completed: '#5eead4',
    canceled: '#fecaca',
    no_show: '#cbd5e1',
    rescheduled: '#fcd34d',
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
                backgroundColor: statuses.map(
                    (item) => statusColors[item.status] ?? '#e5e7eb',
                ),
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