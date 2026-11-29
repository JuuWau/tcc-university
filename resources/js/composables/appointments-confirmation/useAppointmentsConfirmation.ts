import { computed, ref, type Ref } from 'vue';
import axios from 'axios';
import { toast } from 'vue3-toastify';
import type {
    AppointmentConfirmation,
    AppointmentConfirmationPaginatedResponse,
    AppointmentConfirmationPaginationMeta,
    AppointmentConfirmationStatusUpdate,
    AppointmentsConfirmationFilters,
} from '@/types/appointments-confirmation/appointmentsConfirmation';

export function useAppointmentsConfirmation(
    appointments: Ref<AppointmentConfirmation[]>,
    filters: Ref<AppointmentsConfirmationFilters>,
    initialMeta: AppointmentConfirmationPaginationMeta,
) {
    const loading = ref(false);
    const page = ref(initialMeta.current_page);
    const perPage = ref(initialMeta.per_page);
    const total = ref(initialMeta.total);
    const totalPages = ref(initialMeta.last_page);

    const fromTo = computed(() => {
        if (!total.value) return '0';

        const from = (page.value - 1) * perPage.value + 1;
        const to = Math.min(page.value * perPage.value, total.value);

        return `${from}-${to} de ${total.value}`;
    });

    async function searchAppointments(nextPage = page.value) {
        loading.value = true;

        try {
            const hasFilters =
                filters.value.date ||
                filters.value.clinic_id ||
                filters.value.period_id ||
                filters.value.status;

            if (!hasFilters) {
                appointments.value = [];
                page.value = 1;
                total.value = 0;
                totalPages.value = 0;
                return;
            }

            const { data } = await axios.get<AppointmentConfirmationPaginatedResponse>(
                '/appointments-confirmation/list',
                {
                    params: {
                        page: nextPage,
                        per_page: perPage.value,
                        date: filters.value.date,
                        clinic_id: filters.value.clinic_id,
                        period_id: filters.value.period_id,
                        status: filters.value.status,
                    },
                },
            );

            appointments.value = data.data;
            page.value = data.meta.current_page;
            perPage.value = data.meta.per_page;
            total.value = data.meta.total;
            totalPages.value = data.meta.last_page;
        } catch {
            toast.error('Erro ao buscar agendamentos.');
        } finally {
            loading.value = false;
        }
    }

    async function updateAppointmentStatus(
        id: number,
        status: AppointmentConfirmationStatusUpdate,
    ): Promise<boolean> {
        try {
            const response = await axios.patch(
                `/appointments-confirmation/${id}/status`,
                { status },
            );

            toast.success(response.data.message);

            const rowWillLeaveFilteredList =
                status === 'canceled' ||
                (filters.value.status && filters.value.status !== status);

            if (rowWillLeaveFilteredList && appointments.value.length === 1 && page.value > 1) {
                page.value -= 1;
            }

            await searchAppointments(page.value);

            return true;
        } catch {
            toast.error('Erro ao atualizar status.');
            return false;
        }
    }

    return {
        appointments,
        filters,
        loading,
        page,
        perPage,
        total,
        totalPages,
        fromTo,
        searchAppointments,
        updateAppointmentStatus,
    };
}
