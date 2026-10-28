<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import { formatPeriodLabel } from '@/src/utils/formatters';
import axios from 'axios';
import { ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

const props = defineProps<{
    isOpen: boolean;
    studentIds: number[];
    periods: Array<{
        id: number;
        academic_year: string;
        semester: string;
        calendar_year: string;
    }>;
}>();

const emit = defineEmits<{ close: []; updated: [] }>();
const targetPeriod = ref<number | null>(null);
const loading = ref(false);

watch(() => props.isOpen, (isOpen) => {
    if (isOpen) targetPeriod.value = null;
});

function close() {
    targetPeriod.value = null;
    emit('close');
}

async function submit() {
    if (!targetPeriod.value || loading.value) return;
    loading.value = true;
    try {
        await axios.patch('/students/bulk-period', {
            student_ids: props.studentIds,
            period: targetPeriod.value,
        });
        toast.success('Período dos estudantes atualizado com sucesso');
        targetPeriod.value = null;
        emit('updated');
    } catch (error: any) {
        toast.error(error.response?.data?.message ?? 'Erro ao mudar período dos estudantes');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow">
            <FormHeader
                title="Mudar período dos estudantes"
                subtitle="Selecione o período para os estudantes selecionados."
            />
            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-4 py-5">
                    <p class="text-sm text-gray-600">
                        Os agendamentos referentes ao período atual dos {{ studentIds.length }} estudantes selecionados serão cancelados. Confirma a mudança?
                    </p>
                    <AppMultiselect
                        v-model="targetPeriod"
                        :options="periods.map((period) => ({ ...period, name: formatPeriodLabel(period) }))"
                        field-label="Novo período"
                        label="name"
                        value-prop="id"
                        placeholder="Selecione o novo período"
                        :searchable="true"
                        :can-clear="true"
                        :append-to-body="true"
                    />
                </div>
            </div>
            <FormFooter
                :loading="loading"
                action-label="Mudar período"
                @cancel="close"
                @save="submit"
            />
        </div>
    </div>
</template>
