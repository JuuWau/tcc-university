<script setup lang="ts">
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import { PatientDeleteKey, RefreshTableKey } from '@/keys/patients/patientKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import axios from 'axios';
import { inject, ref } from 'vue';
import { toast } from 'vue3-toastify';

const deleteModal = inject(PatientDeleteKey);
const refreshTableRef = inject(RefreshTableKey);
const loading = inject(LoadingKey);
const deletionError = ref('');

if (!deleteModal || !loading) {
    throw new Error('PatientDeleteModal precisa estar dentro do provider');
}

function close() {
    deletionError.value = '';
    deleteModal.isOpen.value = false;
    deleteModal.patient.value = null;
}

async function confirmDelete() {
    const patient = deleteModal.patient.value;
    if (!patient || loading.value) return;

    try {
        deletionError.value = '';
        loading.value = true;
        await axios.delete(`/patients/${patient.id}`);
        toast.success('Paciente excluído com sucesso');
        close();
        refreshTableRef?.value?.();
    } catch (error) {
        const response = axios.isAxiosError<{ message?: string }>(error)
            ? error.response
            : undefined;
        const message = response?.data?.message ?? 'Erro ao excluir paciente';

        if (response?.status === 422) {
            deletionError.value = message;
        } else {
            toast.error(message);
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="deleteModal.isOpen.value"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Excluir paciente"
                subtitle="Confirme a exclusão do paciente."
            />

            <div class="px-6 py-5">
                <p class="text-sm text-gray-600">
                    Tem certeza que deseja excluir
                    <strong class="font-semibold text-gray-900">
                        {{
                            deleteModal.patient.value?.name ??
                            deleteModal.patient.value?.email
                        }}
                    </strong>
                    ?
                    <span class="mt-1 block">
                        Cadastros com vínculos podem ser inativados para
                        preservar o histórico.
                    </span>
                </p>
                <p
                    v-if="deletionError"
                    role="alert"
                    class="mt-3 text-sm text-red-700"
                >
                    {{ deletionError }}
                </p>
            </div>

            <FormFooter
                :loading="loading"
                action="delete"
                action-label="Excluir"
                @cancel="close"
                @delete="confirmDelete"
            />
        </div>
    </div>
</template>
