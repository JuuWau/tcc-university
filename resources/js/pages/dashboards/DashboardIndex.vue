<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import DashboardAdmin from './admin/DashboardAdmin.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import DashboardReceptionist from './receptionist/DashboardReceptionist.vue';
// import DashboardProfessor from './professor/DashboardProfessor.vue';
// import DashboardReceptionist from './recepcionist/DashboardRecepcionist.vue';
// import DashboardStudent from './student/DashboardStudent.vue';

const page = usePage();

const role = computed(() => page.props.auth.user?.roles?.[0]?.name);
console.log('User role:', role.value);
</script>

<template>
    <AppLayout>
        <DashboardAdmin v-if="role === 'Admin'" />

        <!-- <DashboardProfessor v-else-if="role === 'Professor'" /> -->

        <DashboardReceptionist v-else-if="role === 'Recepção'" />

        <!-- <DashboardStudent v-else-if="role === 'Student'" /> -->
    </AppLayout>
</template>