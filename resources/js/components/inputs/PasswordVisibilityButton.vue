<script setup lang="ts">
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    getInput: () => HTMLInputElement | null;
    disabled: boolean;
}>();

const visible = ref(false);

function toggleVisibility() {
    const input = props.getInput();

    if (!input) return;

    visible.value = !visible.value;
    input.type = visible.value ? 'text' : 'password';
}
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        :aria-label="visible ? 'Ocultar senha' : 'Mostrar senha'"
        class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-lg text-gray-500 hover:text-gray-700 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-sky-500 disabled:cursor-not-allowed disabled:opacity-50"
        @click="toggleVisibility"
    >
        <EyeOff v-if="visible" class="size-4" aria-hidden="true" />
        <Eye v-else class="size-4" aria-hidden="true" />
    </button>
</template>
