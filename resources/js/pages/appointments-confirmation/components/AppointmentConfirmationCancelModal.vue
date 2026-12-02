<script setup lang="ts">
import CancelButton from '@/components/buttons/CancelButton.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import { X } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        open: boolean;
        loading?: boolean;
    }>(),
    { loading: false },
);

const emit = defineEmits<{
    confirm: [];
    close: [];
}>();
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @click.self="emit('close')"
    >
        <div
            class="flex w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Cancelar agendamento"
                subtitle="Confirme o cancelamento do agendamento."
            />

            <div class="px-6 py-5">
                <p class="text-sm text-gray-600">
                    Tem certeza que deseja cancelar este agendamento?
                    <span class="mt-2 block font-medium text-red-700">
                        Após o cancelamento, ele sumirá da lista de confirmação.
                    </span>
                </p>
            </div>

            <div
                class="flex shrink-0 justify-end gap-2 border-t border-gray-200 bg-white p-4"
            >
                <CancelButton
                    :label="loading ? 'Aguarde' : 'Voltar'"
                    :disabled="loading"
                    @click="emit('close')"
                />
                <button
                    type="button"
                    :disabled="loading"
                    class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-1 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                    @click="emit('confirm')"
                >
                    <X class="h-4 w-4" />
                    {{ loading ? 'Cancelando...' : 'Cancelar agendamento' }}
                </button>
            </div>
        </div>
    </div>
</template>
