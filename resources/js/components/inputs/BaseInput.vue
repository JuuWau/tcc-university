<script setup lang="ts">
import PasswordVisibilityButton from '@/components/inputs/PasswordVisibilityButton.vue';
import { computed, ref } from 'vue';

import type { Component } from 'vue';

defineOptions({
	inheritAttrs: false,
});

const inputRef = ref<HTMLInputElement | null>(null);

function focus() {
    inputRef.value?.focus();
}

defineExpose({
    focus,
});

interface Props {
	modelValue?: string | number | null;
	label?: string;
	placeholder?: string;
	type?: string;
	disabled?: boolean;
	required?: boolean;
	error?: string;
	icon?: Component;
	name?: string;
	id?: string;
	autocomplete?: string;
}

const props = withDefaults(defineProps<Props>(), {
	modelValue: '',
	label: '',
	placeholder: '',
	type: 'text',
	disabled: false,
	required: false,
	error: '',
	icon: undefined,
	name: undefined,
	id: undefined,
	autocomplete: undefined,
});

const emit = defineEmits<{
	'update:modelValue': [value: string | number | null];
	input: [event: Event];
}>();

const inputValue = computed({
	get: () => props.modelValue ?? '',
	set: (value) => {
		if (props.type === 'number') {
			emit(
				'update:modelValue',
				value === '' ? null : Number(value),
			);

			return;
		}

		emit('update:modelValue', String(value));
	},
});
</script>

<template>
	<div class="w-full">
		<label
			v-if="label"
			:for="id"
			class="mb-1 block text-sm font-medium text-gray-700"
		>
			{{ label }}

			<span
				v-if="required"
				class="text-red-500"
			>
				*
			</span>
		</label>

		<div class="relative">
			<component
				v-if="icon"
				:is="icon"
				class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
			/>

			<input
				ref="inputRef"
				:id="id"
				v-model="inputValue"
				:name="name"
				:type="type"
				:placeholder="placeholder"
				:disabled="disabled"
				:required="required"
				:autocomplete="autocomplete"
				v-bind="$attrs"
				:class="[
					'w-full rounded-lg border bg-white py-2.5 text-sm text-gray-900 transition-[border-color,box-shadow] placeholder:text-gray-400 focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-gray-100',
					type === 'password' ? 'pr-11 [&::-ms-reveal]:hidden' : 'pr-3',
					icon ? 'pl-9' : 'pl-3',
					error
						? 'border-red-300 focus:border-red-500 focus:ring-red-100'
						: 'border-gray-300 focus:border-sky-500 focus:ring-sky-100',
				]"
				@input="emit('input', $event)"
			/>

			<PasswordVisibilityButton
				v-if="type === 'password'"
				:get-input="() => inputRef"
				:disabled="disabled"
			/>
		</div>

		<p
			v-if="error"
			class="mt-1 text-sm text-red-600"
		>
			{{ error }}
		</p>
	</div>
</template>
