<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import Button from '@/components/ui/button/Button.vue';
import { apiErrorMessage, usePatientEvaluations } from '@/composables/patient/usePatientEvaluations';
import { PatientTabContextKey } from '@/keys/patients/patientKeys';
import type { ClinicalEvaluationPayload } from '@/types/patient/clinicalEvaluation';
import { usePage } from '@inertiajs/vue3';
import { computed, inject, onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';
import PatientEvaluationCard from './components/PatientEvaluationCard.vue';
import PatientEvaluationDeleteModal from './components/PatientEvaluationDeleteModal.vue';
import PatientEvaluationForm from './components/PatientEvaluationForm.vue';

const page = usePage();

const can = (permission: string) => {
    const props = page.props as unknown as {
        auth: {
            permissions: string[];
        };
    };

    return props.auth.permissions.includes(permission);
};

const patientContext = inject(PatientTabContextKey);

if (!patientContext) {
    throw new Error('PatientTabContext não foi fornecido.');
}

const patientId = patientContext.patient.value.id;
const canManage = can('patients.personal-page.manageEvaluations');

const {
    evaluations,
    procedures,
    latest,
    loading,
    page: pageNumber,
    perPage,
    total,
    totalPages,
    load,
    create,
    update,
    remove,
} = usePatientEvaluations(patientId);

const fromTo = computed(() => {
    const from = (pageNumber.value - 1) * perPage.value + 1;
    const to = Math.min(pageNumber.value * perPage.value, total.value);

    return total.value ? `${from}-${to} de ${total.value}` : '0';
});

const selectedId = ref<number | null>(null);
const editing = ref(false);
const copiedFrom = ref<string | null>(null);
const saving = ref(false);
const creating = ref(false);
const deletingId = ref<number | null>(null);
const deleting = ref(false);

const pendingDelete = computed(
    () =>
        evaluations.value.find(
            (evaluation) => evaluation.id === deletingId.value,
        ) ?? null,
);

const selected = computed(
    () =>
        evaluations.value.find(
            (evaluation) => evaluation.id === selectedId.value,
        ) ?? null,
);

onMounted(async () => {
    try {
        await load();
    } catch (error) {
        toast.error(apiErrorMessage(error, 'Erro ao carregar avaliações'));
    }
});

async function startEvaluation() {
    if (creating.value) {
        return;
    }

    creating.value = true;

    const source = latest.value;

    try {
        const evaluation = await create({
            complaint: source?.complaint ?? null,
            history: source?.history ?? null,
            medications: source?.medications ?? null,
            allergies: source?.allergies ?? null,
            notes: source?.notes ?? null,
            items: [],
        });

        copiedFrom.value = source?.date ?? null;
        editing.value = true;
        selectedId.value = evaluation.id;
        toast.success('Avaliação criada com sucesso');
    } catch (error) {
        toast.error(apiErrorMessage(error, 'Erro ao criar avaliação'));
    } finally {
        creating.value = false;
    }
}

function viewEvaluation(id: number) {
    copiedFrom.value = null;
    editing.value = false;
    selectedId.value = id;
}

function editEvaluation(id: number) {
    copiedFrom.value = null;
    editing.value = true;
    selectedId.value = id;
}

function closeForm() {
    selectedId.value = null;
    copiedFrom.value = null;
    editing.value = false;
}

function goToPage(newPage: number) {
    if (newPage < 1 || newPage > totalPages.value || newPage === pageNumber.value) {
        return;
    }

    load(newPage).catch((error) => {
        toast.error(apiErrorMessage(error, 'Erro ao carregar avaliações'));
    });
}

function askDelete(id: number) {
    deletingId.value = id;
}

function closeDelete() {
    if (deleting.value) {
        return;
    }

    deletingId.value = null;
}

async function confirmDelete() {
    if (!pendingDelete.value || deleting.value) {
        return;
    }

    const evaluationId = pendingDelete.value.id;
    deleting.value = true;

    try {
        await remove(evaluationId);

        if (selectedId.value === evaluationId) {
            closeForm();
        }

        deletingId.value = null;
        toast.success('Avaliação removida com sucesso');
    } catch (error) {
        toast.error(apiErrorMessage(error, 'Erro ao remover avaliação'));
    } finally {
        deleting.value = false;
    }
}

async function saveEvaluation(payload: ClinicalEvaluationPayload) {
    if (!selected.value || saving.value) {
        return;
    }

    saving.value = true;

    try {
        const evaluation = await update(selected.value.id, payload);
        selectedId.value = evaluation.id;
        copiedFrom.value = null;
        toast.success(
            payload.complete
                ? 'Avaliação concluída com sucesso'
                : 'Avaliação atualizada com sucesso',
        );
        closeForm();
    } catch (error) {
        toast.error(apiErrorMessage(error, 'Erro ao salvar avaliação'));
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <PageHeader
                title="Avaliações"
                description="Registre a anamnese e os procedimentos planejados de cada visita."
            >
                <template #actions>
                    <Button
                        v-if="canManage"
                        class="cursor-pointer rounded-xl bg-sky-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-sky-700"
                        :disabled="creating"
                        @click="startEvaluation"
                    >
                        + Nova avaliação
                    </Button>
                </template>
            </PageHeader>

            <div class="mt-6">
                <div v-if="loading" class="py-4 text-sm text-gray-500">
                    Carregando avaliações...
                </div>

                <div
                    v-else-if="evaluations.length === 0"
                    class="py-4 text-sm text-gray-500"
                >
                    Nenhuma avaliação registrada.
                </div>

                <div v-else class="space-y-3">
                    <PatientEvaluationCard
                        v-for="evaluation in evaluations"
                        :key="evaluation.id"
                        :evaluation="evaluation"
                        @view="viewEvaluation(evaluation.id)"
                        @edit="editEvaluation(evaluation.id)"
                        @remove="askDelete(evaluation.id)"
                    />
                </div>

                <div
                    v-if="totalPages > 0"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2"
                >
                    <p class="text-sm text-gray-600">
                        {{ fromTo }}
                    </p>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="pageNumber <= 1"
                            class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                            @click="goToPage(pageNumber - 1)"
                        >
                            Anterior
                        </button>
                        <button
                            v-for="currentPage in totalPages"
                            :key="currentPage"
                            type="button"
                            :class="[
                                'rounded px-3 py-1 text-sm',
                                currentPage === pageNumber
                                    ? 'bg-sky-600 text-white'
                                    : 'text-gray-600 hover:bg-gray-100',
                            ]"
                            @click="goToPage(currentPage)"
                        >
                            {{ currentPage }}
                        </button>
                        <button
                            type="button"
                            :disabled="pageNumber >= totalPages"
                            class="rounded border border-gray-300 bg-white px-3 py-1 text-sm disabled:opacity-50"
                            @click="goToPage(pageNumber + 1)"
                        >
                            Próxima
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <PatientEvaluationForm
            v-if="selected"
            :evaluation="selected"
            :procedures="procedures"
            :editing="editing"
            :copied-from="copiedFrom"
            :saving="saving"
            @close="closeForm"
            @save="saveEvaluation"
        />

        <PatientEvaluationDeleteModal
            :open="pendingDelete !== null"
            :loading="deleting"
            :date="pendingDelete?.date ?? null"
            @close="closeDelete"
            @confirm="confirmDelete"
        />
    </div>
</template>
