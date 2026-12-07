<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
	value?: string | null;
	params?: {
		value?: string | null;
	};
}>();

const rawValue = computed(() =>
	String(props.params?.value ?? props.value ?? '').trim(),
);
const normalizedValue = computed(() => rawValue.value.toLowerCase());

const statusLabels: Record<string, string> = {
	waiting: 'Aguardando',
	converted: 'Convertido',
	canceled: 'Cancelado',
};

const classes: Record<string, string> = {
	waiting: 'bg-yellow-100 text-yellow-800',
	converted: 'bg-green-100 text-green-800',
	canceled: 'bg-red-100 text-red-800',
};

const label = computed(
	() => (statusLabels[normalizedValue.value] ?? rawValue.value) || 'Desconhecido',
);
const className = computed(
	() => classes[normalizedValue.value] ?? 'bg-gray-100 text-gray-800',
);
</script>

<template>
	<span
		class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
		:class="className"
	>
		{{ label }}
	</span>
</template>
