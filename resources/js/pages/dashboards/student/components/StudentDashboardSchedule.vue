<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { StudentDashboardKey } from '@/keys/dashboards/student/dashboard';

const dashboard = inject(StudentDashboardKey);

if (!dashboard) {
    throw new Error('StudentDashboardKey não foi fornecido.');
}

const schedule = computed(
    () => dashboard.dashboard.value?.schedule ?? [],
);

const expandedDays = ref<Record<string, boolean>>({});

const statusMap: Record<string, { label: string; classes: string }> = {
    scheduled: {
        label: 'Agendado',
        classes: 'bg-sky-200 text-sky-900',
    },
    confirmed: {
        label: 'Confirmado',
        classes: 'bg-green-200 text-green-900',
    },
    waiting: {
        label: 'Aguardando',
        classes: 'bg-amber-200 text-amber-900',
    },
    completed: {
        label: 'Concluído',
        classes: 'bg-teal-300 text-teal-900',
    },
    canceled: {
        label: 'Cancelado',
        classes: 'bg-red-200 text-red-900',
    },
    no_show: {
        label: 'Não compareceu',
        classes: 'bg-slate-300 text-slate-900',
    },
    rescheduled: {
        label: 'Remarcado',
        classes: 'bg-amber-300 text-amber-900',
    },
};

function toggleDay(date: string) {
    expandedDays.value[date] = !expandedDays.value[date];
}

function formatDayLabel(date: string) {
    return new Date(`${date}T12:00:00`).toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatDateTime(value: string) {
    return new Date(value).toLocaleString('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

function clinicSummary(clinics: { name: string | null; specialties: string[] }[]) {
    return clinics
        .map((clinic) => {
            const specialty = clinic.specialties.join(', ');

            if (clinic.name && specialty) {
                return `${clinic.name} · ${specialty}`;
            }

            return clinic.name || specialty || null;
        })
        .filter(Boolean)
        .join(' | ');
}

function timesSummary(clinics: { times: string[] }[]) {
    return clinics
        .flatMap((clinic) => clinic.times)
        .filter((time, index, times) => times.indexOf(time) === index)
        .join(', ');
}

function openPatient(patientId: number) {
    router.visit(`/patients/${patientId}`);
}
</script>

<template>
    <div class="space-y-3 p-5">
        <div
            v-if="schedule.length === 0"
            class="py-8 text-center text-sm text-gray-500"
        >
            Você não possui atendimentos agendados nos próximos 30 dias.
        </div>

        <div
            v-for="day in schedule"
            :key="day.date"
            class="overflow-hidden rounded-lg border border-gray-200"
        >
            <button
                type="button"
                class="flex w-full items-start justify-between gap-4 px-4 py-3 text-left transition hover:bg-gray-50"
                :aria-expanded="Boolean(expandedDays[day.date])"
                @click="toggleDay(day.date)"
            >
                <div class="min-w-0 space-y-1">
                    <p class="text-sm font-semibold capitalize text-gray-900">
                        {{ formatDayLabel(day.date) }}
                    </p>

                    <p class="text-xs text-gray-500">
                        {{ clinicSummary(day.clinics) || 'Clínica não informada' }}
                    </p>

                    <p class="text-xs text-gray-500">
                        Horários: {{ timesSummary(day.clinics) || '-' }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <span
                        class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700"
                    >
                        {{ day.appointments_count }}
                        {{
                            day.appointments_count === 1
                                ? 'atendimento'
                                : 'atendimentos'
                        }}
                    </span>

                    <ChevronDown
                        :size="18"
                        class="text-gray-500 transition-transform duration-200"
                        :class="{ 'rotate-180': expandedDays[day.date] }"
                    />
                </div>
            </button>

            <div
                v-if="expandedDays[day.date]"
                class="space-y-3 border-t border-gray-100 bg-gray-50 px-4 py-3"
            >
                <div
                    v-for="appointment in day.appointments"
                    :key="appointment.id"
                    class="rounded-lg border border-gray-200 bg-white p-3 text-sm"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-medium text-gray-900">
                                <button
                                    v-if="
                                        appointment.can_view_patient &&
                                        appointment.patient_id
                                    "
                                    type="button"
                                    class="text-sky-700 hover:underline"
                                    @click="openPatient(appointment.patient_id)"
                                >
                                    {{ appointment.patient ?? '-' }}
                                </button>
                                <span v-else>
                                    {{ appointment.patient ?? '-' }}
                                </span>
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ formatDateTime(appointment.scheduled_start_at) }}
                            </p>
                        </div>

                        <span
                            v-if="statusMap[appointment.status]"
                            :class="[
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                statusMap[appointment.status].classes,
                            ]"
                        >
                            {{ statusMap[appointment.status].label }}
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-gray-500">
                        {{ appointment.clinic ?? 'Clínica não informada' }}
                        <span v-if="appointment.specialty">
                            · {{ appointment.specialty }}
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
