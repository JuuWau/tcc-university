import axios from 'axios';
import { ref } from 'vue';
import type { ReceptionistDashboard } from '@/types/dashboards/receptionist/dashboard';

interface ClinicOption {
    value: number;
    label: string;
}

interface PeriodOption {
    value: number;
    label: string;
}

export function useReceptionistDashboard() {
    const dashboard = ref<ReceptionistDashboard | null>(null);
    const clinics = ref<ClinicOption[]>([]);
    const periods = ref<PeriodOption[]>([]);
    const loading = ref(false);

    async function loadDashboard() {
        loading.value = true;

        try {
            const response = await axios.get<{
                data: ReceptionistDashboard;
            }>('/dashboard/receptionist/data');

            dashboard.value = response.data.data;
        } finally {
            loading.value = false;
        }
    }

    async function loadClinics() {
        const response = await axios.get<{
            data: ClinicOption[];
        }>('/clinics/options');

        clinics.value = response.data.data;
    }

    async function loadPeriods() {
        const response = await axios.get<{
            data: PeriodOption[];
        }>('/periods/options');

        periods.value = response.data.data;
    }

    return {
        dashboard,
        clinics,
        periods,
        loading,
        loadDashboard,
        loadClinics,
        loadPeriods,
    };
}