<script setup lang="ts">
import { PrePatientForTab } from '@/types/pre-patients/prePatient';
import { FilePlus2, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
	prePatient: PrePatientForTab;
	activeStatus: 'waiting' | 'enrolled';
	isAllowedToEnroll: boolean;
	isAllowedToRemove: boolean;
}>();

const emit = defineEmits<{
	enroll: [prePatient: PrePatientForTab];
	remove: [prePatient: PrePatientForTab];
}>();

const isWaiting = computed(() => props.activeStatus === 'waiting');

const actionAllowed = computed(() =>
	isWaiting.value
		? props.isAllowedToEnroll
		: props.isAllowedToRemove,
);

const enrolledTimeLabel = computed(() => {
	if (!props.prePatient.enrolled_at) {
		return '—';
	}

	const enrolled = new Date(props.prePatient.enrolled_at);
	const today = new Date();

	const enrolledDay = Date.UTC(
		enrolled.getFullYear(),
		enrolled.getMonth(),
		enrolled.getDate(),
	);
	const todayDay = Date.UTC(
		today.getFullYear(),
		today.getMonth(),
		today.getDate(),
	);
	const days = Math.max(
		0,
		Math.floor((todayDay - enrolledDay) / 86_400_000),
	);

	return `${days} ${days === 1 ? 'dia' : 'dias'}`;
});

function executeAction() {
	if (!actionAllowed.value) return;

	if (isWaiting.value) {
		emit('enroll', props.prePatient);
		return;
	}

	emit('remove', props.prePatient);
}
</script>

<template>
	<div
		class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:shadow-md"
	>
		<div class="flex items-start justify-between gap-3">
			<div class="min-w-0 flex-1">
				<p class="truncate text-sm font-semibold text-gray-900">
					{{ prePatient.name }}
				</p>

				<p
					v-if="prePatient.cpf"
					class="mt-1 text-xs text-gray-500"
				>
					CPF: {{ prePatient.cpf }}
				</p>
			</div>

			<span
				class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium"
				:class="
					isWaiting
						? 'bg-amber-100 text-amber-700'
						: 'bg-green-100 text-green-700'
				"
			>
				{{ isWaiting ? 'Lista de Espera' : 'Inscrito' }}
			</span>
		</div>

		<div
			class="mt-4 grid grid-cols-2 gap-3 border-t border-gray-100 pt-3"
		>
			<div>
				<p class="text-xs text-gray-500">
					{{ isWaiting ? 'Tempo na fila' : 'Tempo inscrito' }}
				</p>

				<p class="mt-1 text-sm font-medium text-gray-700">
					{{ enrolledTimeLabel }}
				</p>
			</div>

			<div class="flex items-end justify-end">
				<button
					v-if="actionAllowed"
					type="button"
					class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition"
					:class="
						isWaiting
							? 'bg-green-50 text-green-700 hover:bg-green-100'
							: 'bg-red-50 text-red-700 hover:bg-red-100'
					"
					@click="executeAction"
				>
					<FilePlus2
						v-if="isWaiting"
						class="h-4 w-4"
					/>

					<Trash2
						v-else
						class="h-4 w-4"
					/>

					{{ isWaiting ? 'Inscrever' : 'Remover' }}
				</button>
			</div>
		</div>
	</div>
</template>
