<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { StudentTabContextKey } from '@/keys/students/studentKeys';
import type { PaginationMeta } from '@/types/pagination';
import type { StudentClinicAttendanceRow } from '@/types/student/studentClinicAttendance';
import axios from 'axios';
import { inject, onMounted, ref } from 'vue';
import StudentClinicAttendanceTable from './components/StudentClinicAttendanceTable.vue';

const studentContext = inject(StudentTabContextKey);

if (!studentContext) {
    throw new Error('StudentTabContext não foi fornecido.');
}

const studentId = studentContext.student.value.id;
const clinics = ref<StudentClinicAttendanceRow[]>([]);
const pagination = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref(false);

async function loadClinics(page = 1) {
    if (loading.value) return;

    loading.value = true;
    error.value = false;

    try {
        const { data } = await axios.get<{
            data: StudentClinicAttendanceRow[];
            meta: PaginationMeta;
        }>(`/students/${studentId}/clinic-attendance`, { params: { page } });

        clinics.value = data.data;
        pagination.value = data.meta;
    } catch {
        error.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    void loadClinics();
});
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <PageHeader
            title="Clínicas e frequência"
            description="A frequência considera os dias com presença ou falta registrada."
        />

        <StudentClinicAttendanceTable
            :rows="clinics"
            :pagination="pagination"
            :loading="loading"
            :error="error"
            @change-page="loadClinics"
        />
    </section>
</template>
