<script setup lang="ts">
import { useChartTheme } from '@/composables/useChartTheme';
import { computed, inject } from 'vue';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement,  LineElement, Title, Tooltip, Legend, BarElement } from 'chart.js';
import { Bar } from 'vue-chartjs';
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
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
    const clinics =
        dashboard.dashboard.value?.appointments_by_clinic ?? [];

    return {
        labels: clinics.map((item) => item.clinic),
        datasets: [
            {
                label: 'Atendimentos',
                data: clinics.map((item) => item.total),
                backgroundColor: '#f59e0b',
                borderColor: '#d97706',
                borderWidth: 1,
                borderRadius: 6,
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
                Atendimentos concluídos por clínica
            </h2>

            <p class="text-sm text-gray-500">
                Quantidade de atendimentos concluídos por clínica no período.
            </p>
        </div>

        <div class="h-80">
            <Bar
                :data="chartData"
                :options="chartOptions"
            />
        </div>
    </div>
</template>