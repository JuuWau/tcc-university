<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import DashboardAdmin from './admin/DashboardAdmin.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import DashboardReceptionist from './receptionist/DashboardReceptionist.vue';
import DashboardStudent from './student/DashboardStudent.vue';
import DashboardProfessor from './professor/DashboardProfessor.vue';
import { ROLES } from '@/constants/roles';

const page = usePage();

const roleId = computed(() => page.props.auth.user?.roles?.[0]?.id);
</script>

<template>
    <AppLayout>
        <DashboardAdmin v-if="roleId === ROLES.ADMIN" />

        <DashboardProfessor v-else-if="roleId === ROLES.PROFESSOR" />

        <DashboardReceptionist v-else-if="roleId === ROLES.RECEPTIONIST" />

        <DashboardStudent v-else-if="roleId === ROLES.STUDENT" />
    </AppLayout>
</template>
