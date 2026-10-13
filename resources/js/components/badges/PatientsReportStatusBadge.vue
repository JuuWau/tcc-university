<script setup lang="ts">
import { PATIENT_STATUS_STYLE } from '@/constants/patientStatus';
import { computed } from 'vue';

const props = defineProps<{
    params: {
        value: string;
    };
}>();

const badge = computed(() =>
    PATIENT_STATUS_STYLE[props.params.value] ?? {
        label: props.params.value ?? '-',
        classes: 'bg-gray-100 text-gray-800',
    }
);
</script>

<template>
    <div class="flex h-full items-center justify-center">
        <span
            :class="[
                badge.classes,
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
            ]"
        >
            {{ badge.label }}
        </span>
    </div>
</template>