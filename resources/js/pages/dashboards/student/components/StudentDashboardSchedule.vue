<script setup lang="ts">
import { formatDateTimeShortBr, formatLongDateBr } from '@/src/utils/formatters';
import { APPOINTMENT_STATUS } from '@/constants/appointmentStatus';
import { computed, inject, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ChevronDown, Eye } from 'lucide-vue-next';
import { StudentDashboardKey } from '@/keys/dashboards/student/dashboard';

const dashboard = inject(StudentDashboardKey);

if (!dashboard) {
    throw new Error('StudentDashboardKey não foi fornecido.');
}

const schedule = computed(
    () => dashboard.dashboard.value?.schedule ?? [],
);

const expandedDays = ref<Record<string, boolean>>({});

function toggleDay(date: string) {
    expandedDays.value[date] = !expandedDays.value[date];
}

function formatDayLabel(date: string) {
    return formatLongDateBr(date);
}

function formatDateTime(value: string) {
    return formatDateTimeShortBr(value);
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
                class="flex w-full cursor-pointer items-start justify-between gap-4 px-4 py-3 text-left transition hover:bg-gray-50"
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
                                {{ appointment.patient ?? '-' }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ formatDateTime(appointment.scheduled_start_at) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <span
                                v-if="APPOINTMENT_STATUS[appointment.status]"
                                :class="[
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                    APPOINTMENT_STATUS[appointment.status].classes,
                                ]"
                            >
                                {{ APPOINTMENT_STATUS[appointment.status].label }}
                            </span>

                            <button
                                v-if="
                                    appointment.can_view_patient &&
                                    appointment.patient_id
                                "
                                type="button"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs font-medium text-sky-700 transition hover:bg-sky-50"
                                @click="openPatient(appointment.patient_id)"
                            >
                                <Eye :size="14" />
                                Ver paciente
                            </button>
                        </div>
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
