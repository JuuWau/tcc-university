<script setup lang="ts">
import { provide } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import { useAdminDashboard } from '@/composables/dashboards/admin/useAdminDashboard';
import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

import AdminDashboardFilters from './components/AdminDashboardFilters.vue';
import AdminDashboardSummaryCards from './components/AdminDashboardSummaryCards.vue';
import AdminDashboardAppointmentsChart from './components/AdminDashboardAppointmentsChart.vue';
import AdminDashboardStudentsChart from './components/AdminDashboardStudentsChart.vue';
import AdminDashboardPatientsChart from './components/AdminDashboardPatientsChart.vue';
import AdminDashboardStatusChart from './components/AdminDashboardStatusChart.vue';
import AdminDashboardClinicChart from '@/pages/reports/appointments/components/AdminDashboardClinicChart.vue';
import AdminDashboardAppointmentsTable from './components/AdminDashboardAppointmentsTable.vue';
import AdminDashboardStudentsTable from './components/AdminDashboardStudentsTable.vue';
import AdminDashboardPatientsTable from './components/AdminDashboardPatientsTable.vue';

const dashboard = useAdminDashboard();

provide(AdminDashboardKey, dashboard);
</script>

<template>
        <div class="space-y-6 p-6">
            <div
                class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
            >
                <PageHeader
                    title="Dashboard"
                    description="Visão geral da clínica acadêmica."
                />
            </div>

            <AdminDashboardFilters />

            <div
                v-if="dashboard.loading.value"
                class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
            >
                Carregando...
            </div>

            <template v-else-if="dashboard.dashboard.value">
                <AdminDashboardSummaryCards />

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <AdminDashboardAppointmentsChart />
                    <AdminDashboardAppointmentsTable />
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <AdminDashboardStudentsChart />
                    <AdminDashboardStudentsTable />
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <AdminDashboardPatientsChart />
                    <AdminDashboardPatientsTable />
                </div>

                <AdminDashboardStatusChart />

                <AdminDashboardClinicChart />
            </template>
        </div>
</template>