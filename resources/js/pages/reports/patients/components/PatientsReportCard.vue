<script setup lang="ts">
import { PATIENT_STATUS_STYLE } from '@/constants/patientStatus';
import { computed } from 'vue';
import type { PatientForTab } from '@/types/patient/patient';

const props = defineProps<{
	patient: PatientForTab;
}>();

const status = computed(() =>
	PATIENT_STATUS_STYLE[props.patient.status] ?? {
		label: props.patient.status ?? '-',
		classes: 'bg-gray-100 text-gray-800',
	},
);
</script>

<template>
	<div
		class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm"
	>
		<div class="flex items-start justify-between gap-3">
			<div class="min-w-0">
				<p class="break-words text-sm font-semibold text-gray-900">
					{{ patient.name }}
				</p>

				<p class="mt-1 text-xs text-gray-500">
					Código: {{ patient.code }}
				</p>
			</div>

			<span
				:class="[
					status.classes,
					'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
				]"
			>
				{{ status.label }}
			</span>
		</div>
	</div>
</template>
