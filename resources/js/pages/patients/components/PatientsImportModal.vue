<script setup lang="ts">
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import {
    PatientsImportKey,
    RefreshTableKey,
} from '@/keys/patients/patientKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import axios from 'axios';
import { Check, Download, X } from 'lucide-vue-next';
import { inject, ref } from 'vue';
import { toast } from 'vue3-toastify';

const importModal = inject(PatientsImportKey);

const refreshTableRef = inject<{ value: (() => void) | null }>(RefreshTableKey);

const loading = inject(LoadingKey);

if (!importModal) {
    throw new Error('PatientsImportModal precisa estar dentro do provider');
}

const modal = importModal;

const file = ref<File | null>(null);

const result = ref<{
    imported: number;
    errors: {
        sheet: string;
        row: number;
        patient: string | null;
        message: string;
    }[];
} | null>(null);

function handleFile(event: Event) {
    const target = event.target as HTMLInputElement;

    file.value = target.files?.[0] ?? null;
}

function close() {
    modal.isOpen.value = false;

    file.value = null;
    result.value = null;
}

function formatError(error: {
    sheet: string;
    row: number;
    patient: string | null;
    message: string;
}) {
    const parts = [`Aba: ${error.sheet}`, `Linha: ${error.row}`];

    if (error.patient) {
        parts.push(`Paciente: ${error.patient}`);
    }

    parts.push(error.message);

    return parts.join(' • ');
}

async function pollImport(importId: number) {
    let finished = false;

    const interval = setInterval(async () => {
        if (finished) return;

        try {
            const { data } = await axios.get(`/patients/imports/${importId}`);

            if (data.status !== 'completed' && data.status !== 'failed') {
                return;
            }

            finished = true;
            clearInterval(interval);

            result.value = {
                imported: data.imported,
                errors: data.errors ?? [],
            };

            if (loading) {
                loading.value = false;
            }

            refreshTableRef?.value?.();

            if (data.status === 'failed') {
                toast.error('Erro ao importar pacientes');
                return;
            }

            toast.success('Importação finalizada');
        } catch {
            if (finished) return;

            finished = true;
            clearInterval(interval);

            if (loading) {
                loading.value = false;
            }

            toast.error('Erro ao acompanhar importação');
        }
    }, 2000);
}

async function submit() {
    if (!file.value || loading?.value) return;

    try {
        if (loading) loading.value = true;

        result.value = null;

        const formData = new FormData();

        formData.append('file', file.value);

        const { data } = await axios.post('/patients/import', formData);

        pollImport(data.import_id);
    } catch (error: any) {
        if (loading) loading.value = false;

        toast.error(
            error.response?.data?.message ?? 'Erro ao importar pacientes',
        );
    }
}
</script>

<template>
    <div
        v-if="modal.isOpen.value"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Importar pacientes"
                subtitle="Selecione um arquivo Excel ou CSV para importar os pacientes."
            />
            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-4 py-4">
                    <a
                        href="/patients/import/template"
                        class="inline-flex items-center gap-2 text-sky-600 text-sm font-medium underline-offset-4 hover:underline hover:text-sky-700"
                        download
                    >
                        <Download class="h-4 w-4" />
                        Baixar modelo de Excel
                    </a>
                    <div>
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Arquivo Excel
                        </label>
                        <input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            class="w-full rounded border px-3 py-2 text-sm"
                            @change="handleFile"
                        />
                    </div>
                    <div v-if="file" class="rounded-lg border bg-gray-50 p-3">
                        <p class="text-sm font-medium text-gray-700">
                            {{ file.name }}
                        </p>
                        <p v-if="loading" class="mt-1 text-sm text-sky-600">
                            Processando arquivo...
                        </p>
                    </div>
                    <div v-if="result" class="space-y-4 rounded-lg border p-4">
                        <div class="flex gap-6">
                            <div
                                class="flex items-center gap-1 text-sm text-green-600"
                            >
                                <Check class="h-4 w-4" />
                                <span> {{ result.imported }} importados </span>
                            </div>
                            <div
                                class="flex items-center gap-1 text-sm text-red-600"
                            >
                                <X class="h-4 w-4" />
                                <span> {{ result.errors.length }} erros </span>
                            </div>
                        </div>
                        <div
                            v-if="result.errors.length"
                            class="max-h-64 overflow-y-auto rounded border bg-red-50 p-3"
                        >
                            <div
                                v-for="(error, index) in result.errors"
                                :key="`${error.sheet}-${error.row}-${index}`"
                                class="mb-1 text-sm text-red-700"
                            >
                                {{ formatError(error) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <FormFooter
                :loading="loading"
                action="save"
                action-label="Importar"
                @cancel="close"
                @save="submit"
            />
        </div>
    </div>
</template>
