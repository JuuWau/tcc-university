<script setup lang="ts">
import { useChartTheme } from '@/composables/useChartTheme';
import { computed, inject } from 'vue';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement,  LineElement, Title, Tooltip, Legend } from 'chart.js';
import { Line } from 'vue-chartjs';
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
);

const dashboard = inject(AdminDashboardKey);

if (!dashboard) {
    throw new Error(
        'AdminDashboardKey não foi fornecido.',
    );
}

const chartTheme = useChartTheme();

const chartData = computed(() => {
    const evolution =
        dashboard.dashboard.value?.new_patients_evolution ?? [];

    return {
        labels: evolution.map((item) => item.label),
        datasets: [
            {
                label: 'Novos pacientes',
                data: evolution.map((item) => item.total),
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34, 197, 94, 0.12)',
                pointBackgroundColor: '#22c55e',
                pointBorderColor: chartTheme.value.surface,
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                borderWidth: 3,
                tension: 0.3,
                fill: true,
            },
        ],
    };
});

const chartOptions = computed(() => ({
    color: chartTheme.value.color,
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
        tooltip: {
            mode: 'index' as const,
            intersect: false,
        },
    },
    scales: chartTheme.value.scales,
}));
</script>

<template>
    <div
        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
    >
        <div class="mb-5">
            <h2 class="text-base font-semibold text-gray-900">
                Novos pacientes
            </h2>

            <p class="text-sm text-gray-500">
                Quantidade de pacientes cadastrados no período.
            </p>
        </div>

        <div class="h-80">
            <Line
                :data="chartData"
                :options="chartOptions"
            />
        </div>
    </div>
</template>