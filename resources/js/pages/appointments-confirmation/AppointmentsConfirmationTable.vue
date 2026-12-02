<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { AgGridVue } from 'ag-grid-vue3';
import { AG_GRID_LOCALE_BR } from '@ag-grid-community/locale';
import StatusBadgeAppointment from '@/components/badges/StatusBadgeAppointment.vue';
import WhatsappButton from '@/components/buttons/WhatsappButton.vue';
import AppointmentActions from '@/components/buttons/AppointmentActions.vue';
import AppointmentConfirmationCard from './components/AppointmentConfirmationCard.vue';
import AppointmentConfirmationCancelModal from './components/AppointmentConfirmationCancelModal.vue';
import { AppointmentsConfirmationKey } from '@/keys/appointments-confirmation/appointmentsConfirmationKeys';

import {
    formatDateBr,
    formatTime,
    formatTimeRange,
} from '@/src/utils/formatters';

const context = inject(AppointmentsConfirmationKey);

if (!context) {
    throw new Error(
        'AppointmentsConfirmation deve ser usado dentro de AppointmentsConfirmation.',
    );
}

const appointments = computed(
    () => context.appointments.value,
);

const loading = computed(
    () => context.loading.value,
);

const { page, total, totalPages, fromTo, searchAppointments } = context;

const cancellationTarget = ref<any | null>(null);
const cancellationLoading = ref(false);

async function confirmAppointment(row: any) {
    await context.updateAppointmentStatus(
        row.id,
        'confirmed',
    );
}

async function cancelAppointment(row: any) {
    if (row.status === 'confirmed') {
        await scheduleAppointment(row);
        return;
    }

    cancellationTarget.value = row;
}

function closeCancellationModal() {
    if (cancellationLoading.value) return;

    cancellationTarget.value = null;
}

async function confirmCancellation() {
    const appointment = cancellationTarget.value;
    if (!appointment || cancellationLoading.value) return;

    cancellationLoading.value = true;
    const updated = await context.updateAppointmentStatus(
        appointment.id,
        'canceled',
    );
    cancellationLoading.value = false;

    if (updated) {
        cancellationTarget.value = null;
    }
}

async function scheduleAppointment(row: any) {
    await context.updateAppointmentStatus(
        row.id,
        'scheduled',
    );
}

function goToPage(nextPage: number) {
    if (nextPage >= 1 && nextPage <= totalPages.value && nextPage !== page.value) {
        void searchAppointments(nextPage);
    }
}

function whatsappMessage(appointment: any) {
    const patientName =
        appointment.patient?.name ?? 'Paciente';

    const date = formatDateBr(
        appointment.scheduled_start_at,
    );

    const startTime = formatTime(appointment.scheduled_start_at);

    return `Olá ${patientName},

Seu atendimento está agendado para ${date} às ${startTime}.

Podemos confirmar sua presença?`;
}

function openWhatsapp(appointment: any) {
    const phone = appointment.patient?.phone;

    if (!phone) {
        return;
    }

    const message = whatsappMessage(appointment);

    const whatsappUrl =
        `https://wa.me/${phone.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`;

    window.open(
        whatsappUrl,
        '_blank',
    );
}

const columnDefs = [
    {
        headerName: 'Data e Horário',
        flex: 0.8,

        cellRenderer: (params: any) => {
            if (!params.data) {
                return '';
            }

            const date = formatDateBr(
                params.data.scheduled_start_at,
            );

            const timeRange = formatTimeRange(
                params.data.scheduled_start_at,
                params.data.scheduled_end_at,
            );

            return `
                <div class="flex h-full flex-col justify-center leading-tight">
                    <div class="font-medium">
                        ${date}
                    </div>

                    <div class="text-xs text-gray-500">
                        ${timeRange}
                    </div>
                </div>
            `;
        },
    },

    {
        headerName: 'Paciente e Aluno',
        flex: 2.5,

        cellRenderer: (params: any) => `
            <div class="flex h-full flex-col justify-center leading-tight">
                <div class="font-medium">
                    (${params.data.patient?.code ?? '-'})
                    ${params.data.patient?.name ?? '-'}
                </div>

                <div class="text-xs text-gray-500">
                    (${params.data.student?.registration ?? '-'})
                    ${params.data.student?.name ?? '-'}
                </div>
            </div>
        `,
    },

    {
        headerName: 'Clínica e Período',
        flex: 1.2,

        cellRenderer: (params: any) => `
            <div class="flex h-full flex-col justify-center leading-tight">
                <div class="font-medium">
                    ${params.data.clinic?.name ?? '-'}
                </div>

                <div class="text-xs text-gray-500">
                    ${params.data.period?.name ?? '-'}
                </div>
            </div>
        `,
    },

    {
        headerName: 'Status',
        field: 'status',
        flex: 1,
        cellRenderer: StatusBadgeAppointment,
    },

    {
        headerName: 'WhatsApp',
        flex: 0.8,

        cellRenderer: WhatsappButton,

        cellRendererParams: (params: any) => ({
            phone: params.data.patient?.phone,
            message: whatsappMessage(params.data),
        }),
    },

    {
        headerName: 'Ações',
        flex: 1,

        cellRenderer: AppointmentActions,

        cellRendererParams: () => ({
            onConfirm: confirmAppointment,
            onCancel: cancelAppointment,
            onSchedule: scheduleAppointment,
        }),
    },
];

const defaultColDef = {
    flex: 1,
    resizable: true,
};
</script>

<template>
    <div class="w-full">
        <div class="hidden md:block">
            <div
                class="ag-theme-alpine relative h-[500px] overflow-hidden rounded-lg border border-gray-200"
            >
                <div
                    v-if="loading"
                    class="absolute inset-0 z-10 flex items-center justify-center bg-white/70 backdrop-blur-sm"
                >
                    <div class="flex items-center gap-2 text-sm text-gray-600">
                        <span
                            class="h-4 w-4 animate-spin rounded-full border-2 border-gray-300 border-t-transparent"
                        ></span>
                        Carregando agendamentos...
                    </div>
                </div>

                <AgGridVue
                    class="ag-theme-alpine h-full w-full"
                    :rowData="appointments"
                    :columnDefs="columnDefs"
                    :defaultColDef="defaultColDef"
                    :rowHeight="60"
                    :localeText="AG_GRID_LOCALE_BR"
                />
            </div>
        </div>

        <div class="space-y-3 md:hidden">
            <div
                v-if="loading"
                class="flex min-h-40 items-center justify-center rounded-lg border border-gray-200 bg-white text-sm text-gray-500"
            >
                Carregando agendamentos...
            </div>

            <template v-else>
                <div
                    v-if="appointments.length === 0"
                    class="rounded-lg border border-dashed border-gray-300 bg-white px-6 py-10 text-center"
                >
                    <p class="text-sm font-medium text-gray-600">
                        Nenhum agendamento encontrado.
                    </p>

                    <p class="mt-1 text-xs text-gray-400">
                        Não existem agendamentos para os filtros selecionados.
                    </p>
                </div>

                <AppointmentConfirmationCard
                    v-for="appointment in appointments"
                    :key="appointment.id"
                    :appointment="appointment"
                    @confirm="confirmAppointment"
                    @cancel="cancelAppointment"
                    @schedule="scheduleAppointment"
                    @whatsapp="openWhatsapp"
                />
            </template>
        </div>

        <div
            v-if="total > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-2"
        >
            <p class="text-sm text-gray-600">
                {{ fromTo }}
            </p>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    :disabled="page <= 1 || loading"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                    @click="goToPage(page - 1)"
                >
                    Anterior
                </button>

                <template v-for="pageNumber in totalPages" :key="pageNumber">
                    <button
                        v-if="
                            pageNumber === 1 ||
                            pageNumber === totalPages ||
                            (pageNumber >= page - 2 && pageNumber <= page + 2)
                        "
                        type="button"
                        :disabled="loading"
                        :class="[
                            'rounded px-3 py-1 text-sm disabled:opacity-50',
                            pageNumber === page
                                ? 'bg-sky-600 text-white'
                                : 'text-gray-600 hover:bg-gray-100',
                        ]"
                        @click="goToPage(pageNumber)"
                    >
                        {{ pageNumber }}
                    </button>

                    <span
                        v-else-if="pageNumber === page - 3 || pageNumber === page + 3"
                        class="px-1 text-gray-500"
                    >
                        …
                    </span>
                </template>

                <button
                    type="button"
                    :disabled="page >= totalPages || loading"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                    @click="goToPage(page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>

        <AppointmentConfirmationCancelModal
            :open="Boolean(cancellationTarget)"
            :loading="cancellationLoading"
            @close="closeCancellationModal"
            @confirm="confirmCancellation"
        />
    </div>
</template>
