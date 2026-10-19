<script setup lang="ts">
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';

defineProps<{
    open: boolean;
    loading: boolean;
    date: string | null;
}>();

const emit = defineEmits<{
    close: [];
    confirm: [];
}>();
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Excluir avaliação"
                subtitle="Confirme a exclusão do rascunho."
            />

            <div class="px-6 py-5">
                <p class="text-sm leading-relaxed text-gray-600">
                    Tem certeza que deseja excluir
                    {{ date ? `a avaliação de ${date}` : 'esta avaliação' }}?
                </p>

                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm text-red-700">
                        Esta ação não poderá ser desfeita.
                    </p>
                </div>
            </div>

            <FormFooter
                :loading="loading"
                action="delete"
                action-label="Excluir"
                @cancel="emit('close')"
                @delete="emit('confirm')"
            />
        </div>
    </div>
</template>
