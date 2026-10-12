<script setup lang="ts">
import { computed, inject } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { ProfessorDashboardKey } from '@/keys/dashboards/professor/dashboard';
import { formatDateBr, formatTime } from '@/src/utils/formatters';

const dashboard = inject(ProfessorDashboardKey);

if (!dashboard) {
    throw new Error('ProfessorDashboardKey não foi fornecido.');
}

const page = usePage();

const sessions = computed(
    () => dashboard.dashboard.value?.upcoming_sessions ?? [],
);

const canOpenAttendance = computed(() => {
    const auth = page.props.auth as { permissions?: string[] };

    return auth.permissions?.includes('attendance.view') ?? false;
});

function openAttendanceList() {
    router.visit('/attendance/clinics');
}
</script>

<template>
    <div class="space-y-3 p-5">
        <div
            v-if="sessions.length === 0"
            class="py-8 text-center text-sm text-gray-500"
        >
            Não há próximas clínicas cadastradas para você.
        </div>

        <ul v-else class="divide-y divide-gray-100 rounded-lg border border-gray-200">
            <li
                v-for="session in sessions"
                :key="session.id"
                class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="text-sm font-medium text-gray-900">
                        {{ session.clinic ?? 'Clínica não informada' }}
                    </p>

                    <p class="text-xs text-gray-500">
                        {{ session.period ?? 'Período não informado' }}
                    </p>
                </div>

                <p class="text-xs text-gray-500 sm:text-right">
                    {{ formatDateBr(session.date) }}
                    ·
                    {{ formatTime(session.start_time ?? '') }}
                    –
                    {{ formatTime(session.end_time ?? '') }}
                </p>
            </li>
        </ul>

        <div v-if="canOpenAttendance" class="pt-1">
            <button
                type="button"
                class="text-sm font-medium text-sky-700 hover:underline"
                @click="openAttendanceList"
            >
                Ver controle de presença
            </button>
        </div>
    </div>
</template>
