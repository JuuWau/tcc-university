<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';

const props = defineProps<{
    params: {
        data: {
            id?: number;
            patient_id?: number | null;
            patient?: string | null;
            name?: string;
            can_view?: boolean;
            can_view_patient?: boolean;
        };
    };
}>();

const record = props.params.data;

const patientId = record.patient_id ?? record.id ?? null;
const canView = record.can_view ?? record.can_view_patient ?? false;

function openPatient() {
    if (!canView || !patientId) {
        return;
    }

    router.visit(`/patients/${patientId}`);
}
</script>

<template>
    <button
        v-if="canView && patientId"
        type="button"
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs font-medium text-sky-700 transition hover:bg-sky-50"
        @click="openPatient"
    >
        <Eye :size="14" />
        Ver paciente
    </button>
    <span v-else class="text-gray-500">-</span>
</template>
