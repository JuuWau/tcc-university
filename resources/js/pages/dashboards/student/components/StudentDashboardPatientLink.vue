<script setup lang="ts">
import { router } from '@inertiajs/vue3';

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
const label = record.patient ?? record.name ?? '-';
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
        class="text-left font-medium text-sky-700 hover:underline"
        @click="openPatient"
    >
        {{ label }}
    </button>
    <span v-else>
        {{ label }}
    </span>
</template>
