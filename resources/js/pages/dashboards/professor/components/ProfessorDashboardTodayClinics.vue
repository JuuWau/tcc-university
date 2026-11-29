<script setup lang="ts">
import { APPOINTMENT_STATUS } from '@/constants/appointmentStatus';
import axios from 'axios';
import { computed, inject, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ChevronDown, ClipboardCheck } from 'lucide-vue-next';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';
import { formatTime } from '@/src/utils/formatters';
import type {
    ProfessorDashboardAppointment,
    ProfessorDashboardTodaySession,
} from '@/types/dashboards/professor/dashboard';

const dashboard = inject(ProfessorDashboardKey);

if (!dashboard) {
    throw new Error('ProfessorDashboardKey não foi fornecido.');
}

const sessions = computed(
    () => dashboard.dashboard.value?.today_sessions ?? [],
);

const expandedSessions = ref<Record<number, boolean>>({});
const appointmentPages = ref<Record<number, {
    data: ProfessorDashboardAppointment[];
    currentPage: number;
    lastPage: number;
    total: number;
}>>({});
const appointmentsLoading = ref<Record<number, boolean>>({});
const appointmentsErrors = ref<Record<number, string>>({});

async function toggleSession(id: number) {
    const isOpening = !expandedSessions.value[id];
    expandedSessions.value[id] = isOpening;

    if (isOpening && !appointmentPages.value[id]) {
        await loadSessionAppointments(id);
    }
}

async function loadSessionAppointments(sessionId: number, page = 1) {
    if (appointmentsLoading.value[sessionId]) return;

    appointmentsLoading.value[sessionId] = true;
    delete appointmentsErrors.value[sessionId];

    try {
        const { data } = await axios.get(`/dashboard/professor/sessions/${sessionId}/appointments`, {
            params: { page, per_page: 10 },
        });

        appointmentPages.value[sessionId] = {
            data: data.data,
            currentPage: data.meta.current_page,
            lastPage: data.meta.last_page,
            total: data.meta.total,
        };
    } catch {
        appointmentsErrors.value[sessionId] = 'Não foi possível carregar os pacientes agendados.';
    } finally {
        appointmentsLoading.value[sessionId] = false;
    }
}

function sessionSubtitle(session: ProfessorDashboardTodaySession) {
    const specialties = session.specialties.filter(Boolean).join(', ');

    return [session.period, specialties].filter(Boolean).join(' · ');
}

function appointmentTime(value: string | null) {
    if (!value) {
        return '-';
    }

    return formatTime(value);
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
                    v-if="appointmentsLoading[session.id]"
                    class="py-6 text-center text-sm text-gray-500"
                >
                    Carregando pacientes agendados...
                </div>

                <div
                    v-else-if="appointmentsErrors[session.id]"
                    class="rounded-lg border border-dashed border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500"
                >
                    <p>{{ appointmentsErrors[session.id] }}</p>
                    <button
                        type="button"
                        class="mt-2 font-medium text-sky-700 hover:underline"
                        @click="loadSessionAppointments(session.id)"
                    >
                        Tentar novamente
                    </button>
                </div>

                <div
                    v-else-if="!appointmentPages[session.id]?.data.length"
                    class="rounded-lg border border-dashed border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500"
                >
                    Nenhum atendimento válido nesta sessão.
                </div>

                <template v-else>
                    <div
                        v-for="appointment in appointmentPages[session.id]?.data ?? []"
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
                                v-if="APPOINTMENT_STATUS[appointment.status]"
                                :class="[
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                    APPOINTMENT_STATUS[appointment.status].classes,
                                ]"
                            >
                                {{ APPOINTMENT_STATUS[appointment.status].label }}
                            </span>
                        </div>

                        <p class="mt-2 text-xs text-gray-500">
                            Aluno:
                            {{ appointment.student ?? '-' }}
                        </p>
                    </div>

                    <div
                        v-if="(appointmentPages[session.id]?.total ?? 0) > 0"
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-xs text-gray-600">
                            {{ appointmentPages[session.id]?.total }} atendimentos
                        </p>

                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                type="button"
                                :disabled="(appointmentPages[session.id]?.currentPage ?? 1) <= 1 || appointmentsLoading[session.id]"
                                class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                                @click="loadSessionAppointments(session.id, (appointmentPages[session.id]?.currentPage ?? 1) - 1)"
                            >
                                Anterior
                            </button>

                            <template
                                v-for="pageNumber in (appointmentPages[session.id]?.lastPage ?? 0)"
                                :key="pageNumber"
                            >
                                <button
                                    v-if="
                                        pageNumber === 1 ||
                                        pageNumber === appointmentPages[session.id]?.lastPage ||
                                        (pageNumber >= (appointmentPages[session.id]?.currentPage ?? 1) - 2 &&
                                            pageNumber <= (appointmentPages[session.id]?.currentPage ?? 1) + 2)
                                    "
                                    type="button"
                                    :disabled="appointmentsLoading[session.id]"
                                    :class="[
                                        'rounded px-3 py-1 text-sm disabled:opacity-50',
                                        pageNumber === appointmentPages[session.id]?.currentPage
                                            ? 'bg-sky-600 text-white'
                                            : 'text-gray-600 hover:bg-gray-100',
                                    ]"
                                    @click="loadSessionAppointments(session.id, pageNumber)"
                                >
                                    {{ pageNumber }}
                                </button>

                                <span
                                    v-else-if="
                                        pageNumber === (appointmentPages[session.id]?.currentPage ?? 1) - 3 ||
                                        pageNumber === (appointmentPages[session.id]?.currentPage ?? 1) + 3
                                    "
                                    class="px-1 text-gray-500"
                                >
                                    …
                                </span>
                            </template>

                            <button
                                type="button"
                                :disabled="(appointmentPages[session.id]?.currentPage ?? 1) >= (appointmentPages[session.id]?.lastPage ?? 1) || appointmentsLoading[session.id]"
                                class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                                @click="loadSessionAppointments(session.id, (appointmentPages[session.id]?.currentPage ?? 1) + 1)"
                            >
                                Próxima
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
