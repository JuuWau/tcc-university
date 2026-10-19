<script setup lang="ts">
import type { ClinicalEvaluation } from '@/types/patient/clinicalEvaluation';
import { Eye, Pencil, Trash2 } from 'lucide-vue-next';

defineProps<{
    evaluation: ClinicalEvaluation;
}>();

const emit = defineEmits<{
    view: [];
    edit: [];
    remove: [];
}>();

function statusLabel(status: ClinicalEvaluation['status']) {
    return status === 'draft' ? 'Rascunho' : 'Concluída';
}

function statusClass(status: ClinicalEvaluation['status']) {
    return status === 'draft'
        ? 'bg-yellow-100 text-yellow-800'
        : 'bg-emerald-100 text-emerald-800';
}
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-4">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <div>
                <p class="text-sm font-semibold text-gray-900">
                    {{ evaluation.date }}
                </p>
                <p class="text-sm text-gray-500">
                    {{ evaluation.time }}
                </p>
            </div>

            <span
                class="rounded-full px-2.5 py-1 text-xs font-medium"
                :class="statusClass(evaluation.status)"
            >
                {{ statusLabel(evaluation.status) }}
            </span>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <p class="text-xs font-medium text-gray-400">
                    Autor
                </p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ evaluation.author ?? 'Não informado' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400">
                    Queixa
                </p>
                <p class="mt-1 line-clamp-2 text-sm text-gray-700">
                    {{ evaluation.complaint || 'Não informada' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400">
                    Procedimentos
                </p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ evaluation.items.length }}
                </p>
            </div>
        </div>

        <div
            class="mt-4 flex items-center justify-end gap-4 border-t border-gray-100 pt-3"
        >
            <Eye
                class="cursor-pointer text-blue-600 hover:text-blue-800"
                :size="20"
                title="Visualizar"
                @click="emit('view')"
            />

            <Pencil
                v-if="evaluation.can_manage"
                class="cursor-pointer text-blue-500 hover:text-blue-700"
                :size="20"
                title="Editar"
                @click="emit('edit')"
            />

            <Trash2
                v-if="evaluation.can_manage"
                class="cursor-pointer text-red-500 hover:text-red-700"
                :size="20"
                title="Excluir"
                @click="emit('remove')"
            />
        </div>
    </div>
</template>
