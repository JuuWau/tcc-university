<template>
    <AppLayout>
        <div class="w-full space-y-8 p-4 sm:p-8">
            <StudentHeader />

            <div
                v-if="isInactive"
                class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                role="status"
            >
                Este aluno está inativo. Não é possível editar seus dados ou realizar agendamentos.
            </div>

            <nav class="flex flex-wrap gap-2 rounded-2xl bg-gray-100 p-1">
                <button
                    v-for="tab in visibleTabs"
                    :key="tab.key"
                    @click="activeTab = tab.key"
                    class="cursor-pointer rounded-xl px-4 py-2 text-sm font-medium transition"
                    :class="
                        activeTab === tab.key
                            ? 'bg-white text-sky-600 shadow'
                            : 'text-gray-500 hover:text-gray-700'
                    "
                >
                    {{ tab.label }}
                </button>
            </nav>

            <div>
                <StudentPersonalData v-if="activeTab === 'personal'" />
                <StudentScheduleTab 
                    v-if="
                        activeTab === 'calendar' &&
                        can('students.personal-page.viewSchedule')
                    "
                />
                <StudentClinicAttendance
                    v-if="activeTab === 'clinics'"
                    :key="findCurrentStudentPeriod(student.periods)?.id"
                />
                <StudentAppointments v-if="activeTab === 'appointments'" />
                <StudentActionLogs
                    v-if="activeTab === 'logs' &&
                    can('action-logs.view')"
                />
            </div>
        </div>

        <StudentsEditModal @updated="onStudentUpdated" />
        <StudentAcademicDataEditModal @updated="onAcademicDataUpdated" />
    </AppLayout>
</template>

<script setup lang="ts">
import { StudentTabContextKey } from '@/keys/students/studentKeys';
import AppLayout from '@/layouts/AppLayout.vue';
import StudentAcademicDataEditModal from '@/pages/students/components/StudentAcademicDataEditModal.vue';
import StudentsEditModal from '@/pages/students/components/StudentsEditModal.vue';
import StudentHeader from '@/pages/students/StudentHeader.vue';
import StudentAppointments from '@/pages/students/tabs/StudentAppointments.vue';
import StudentClinicAttendance from '@/pages/students/tabs/StudentClinicAttendance.vue';
import StudentPersonalData from '@/pages/students/tabs/StudentPersonalData.vue';
import StudentActionLogs from '@/pages/users/tabs/UserActionLogs.vue';
import { findCurrentStudentPeriod } from '@/src/utils/studentPeriods';
// import StudentCalendar from '@/pages/students/tabs/StudentCalendar.vue';
import { useUserActionLogs } from '@/composables/user/useUserActionLogs.js';
import { UserActionLogsContextKey } from '@/keys/action-logs/userActionLogsKeys.js';
import type { Student } from '@/types/student/student';
import { router, usePage } from '@inertiajs/vue3';
import { computed, provide, ref, watch } from 'vue';
import StudentScheduleTab from './tabs/StudentScheduleTab.vue';

const page = usePage();

const student = computed(
    () => (page.props as unknown as { student: Student }).student,
);

const can = (permission: string) => {
    const props = page.props as unknown as {
        auth: {
            permissions: string[];
        };
    };

    return props.auth.permissions.includes(permission);
};

const isInactive = computed(() => !!student.value.deleted_at);

const editModalOpen = ref(false);
const academicDataEditModalOpen = ref(false);
provide(StudentTabContextKey, {
    student,
    isInactive,
    editModalOpen,
    academicDataEditModalOpen,
});

const actionLogs = useUserActionLogs(
    'students',
    computed(() => student.value.id),
);

provide(UserActionLogsContextKey, actionLogs);

type StudentTab = 'personal' | 'calendar' | 'clinics' | 'appointments' | 'logs';

const activeTab = ref<StudentTab>(
    'personal',
);

const tabs: {
    key: StudentTab;
    label: string;
    permission?: string;
}[] = [
    { key: 'personal', label: 'Dados pessoais' },
    {
        key: 'calendar',
        label: 'Agenda',
        permission: 'students.personal-page.viewSchedule',
    },
    { key: 'clinics', label: 'Clínicas' },
    { key: 'appointments', label: 'Atendimentos' },
    {
        key: 'logs',
        label: 'Histórico de ações',
        permission: 'action-logs.view',
    },
];

const visibleTabs = computed(() => {
    return tabs.filter((tab) => {
        return !tab.permission || can(tab.permission);
    });
});

function onStudentUpdated() {
    editModalOpen.value = false;
    void router.reload();
}

function onAcademicDataUpdated() {
    academicDataEditModalOpen.value = false;
    void router.reload();
}

watch(activeTab, async (tab) => {
    if (
        tab === 'logs' &&
        can('action-logs.view') &&
        actionLogs.logs.value.data.length === 0
    ) {
        await actionLogs.load();
    }
});
</script>
