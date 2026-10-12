<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ChevronDown, ClipboardCheck } from 'lucide-vue-next';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';
import { formatTime } from '@/src/utils/formatters';
import type { ProfessorDashboardTodaySession } from '@/types/dashboards/professor/dashboard';

const dashboard = inject(ProfessorDashboardKey);

if (!dashboard) {
    throw new Error('ProfessorDashboardKey não foi fornecido.');
}

const sessions = computed(
    () => dashboard.dashboard.value?.today_sessions ?? [],
);

const expandedSessions = ref<Record<number, boolean>>({});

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

function toggleSession(id: number) {
    expandedSessions.value[id] = !expandedSessions.value[id];
}

function sessionSubtitle(session: ProfessorDashboardTodaySession) {
    const specialties = session.specialties.filter(Boolean).join(', ');

    return [session.period, specialties].filter(Boolean).join(' · ');
}

function appointmentTime(value: string | null) {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleTimeString('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function openAttendance(session: ProfessorDashboardTodaySession) {
    if (!session.can_open_attendance) {
        return;
    }

    router.visit(
        `/attendance/clinics/${session.clinic_id}?period_id=${session.period_id}&slot_id=${session.id}`,
    );
}
</script>

<template>
    <div class="space-y-3 p-5">
        <div
            v-if="sessions.length === 0"
            class="py-8 text-center text-sm text-gray-500"
        >
            Você não possui clínicas previstas para hoje.
        </div>

        <div
            v-for="session in sessions"
            :key="session.id"
            class="overflow-hidden rounded-lg border border-gray-200"
        >
            <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-start sm:justify-between">
                <button
                    type="button"
                    class="min-w-0 flex-1 text-left"
                    :aria-expanded="Boolean(expandedSessions[session.id])"
                    @click="toggleSession(session.id)"
                >
                    <p class="text-sm font-semibold text-gray-900">
                        {{ session.clinic ?? 'Clínica não informada' }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        {{ formatTime(session.start_time ?? '') }}
                        –
                        {{ formatTime(session.end_time ?? '') }}
                    </p>

                    <p
                        v-if="sessionSubtitle(session)"
                        class="mt-1 text-xs text-gray-500"
                    >
                        {{ sessionSubtitle(session) }}
                    </p>
                </button>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <span
                        class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700"
                    >
                        {{ session.appointments_count }}
                        {{
                            session.appointments_count === 1
                                ? 'atendimento'
                                : 'atendimentos'
                        }}
                    </span>

                    <span
                        class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700"
                    >
                        {{ session.students_count }}
                        {{
                            session.students_count === 1
                                ? 'aluno'
                                : 'alunos'
                        }}
                    </span>

                    <button
                        v-if="session.can_open_attendance"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 transition hover:bg-sky-100"
                        @click="openAttendance(session)"
                    >
                        <ClipboardCheck class="h-3.5 w-3.5" />
                        Chamada
                    </button>

                    <button
                        type="button"
                        class="rounded-lg p-1 text-gray-500 transition hover:bg-gray-50"
                        :aria-expanded="Boolean(expandedSessions[session.id])"
                        @click="toggleSession(session.id)"
                    >
                        <ChevronDown
                            :size="18"
                            class="transition-transform duration-200"
                            :class="{ 'rotate-180': expandedSessions[session.id] }"
                        />
                    </button>
                </div>
            </div>

            <div
                v-if="expandedSessions[session.id]"
                class="space-y-3 border-t border-gray-100 bg-gray-50 px-4 py-3"
            >
                <p class="text-xs font-medium text-gray-500">
                    Pacientes agendados
                </p>

                <div
                    v-if="session.appointments.length === 0"
                    class="rounded-lg border border-dashed border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500"
                >
                    Nenhum atendimento válido nesta sessão.
                </div>

                <div
                    v-for="appointment in session.appointments"
                    :key="appointment.id"
                    class="rounded-lg border border-gray-200 bg-white p-3 text-sm"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-medium text-gray-900">
                                {{ appointment.patient ?? '-' }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ appointmentTime(appointment.scheduled_start_at) }}
                                <span v-if="appointment.scheduled_end_at">
                                    –
                                    {{ appointmentTime(appointment.scheduled_end_at) }}
                                </span>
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
                        Aluno:
                        {{ appointment.student ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
