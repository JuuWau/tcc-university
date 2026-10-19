<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import CancelButton from '@/components/buttons/CancelButton.vue';
import SaveButton from '@/components/buttons/SaveButton.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import BaseTextarea from '@/components/inputs/BaseTextarea.vue';
import Button from '@/components/ui/button/Button.vue';
import LoadingSpinner from '@/components/ui/spinner/Spinner.vue';
import type { ClinicalEvaluation, ClinicalEvaluationPayload, ClinicalEvaluationProcedure } from '@/types/patient/clinicalEvaluation';
import { CheckCircle2, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';
import PatientOdontogram from './PatientOdontogram.vue';

interface FormItem {
    key: string;
    procedureId: number;
    tooth: string | null;
    note: string;
    procedureName: string;
    specialty: string | null;
}

const props = defineProps<{
    evaluation: ClinicalEvaluation;
    procedures: ClinicalEvaluationProcedure[];
    editing: boolean;
    copiedFrom: string | null;
    saving: boolean;
}>();

const emit = defineEmits<{
    close: [];
    save: [payload: ClinicalEvaluationPayload];
}>();

const procedureOptions = computed(() =>
    props.procedures.map((procedure) => ({
        label: procedure.specialty
            ? `${procedure.name} · ${procedure.specialty}`
            : procedure.name,
        value: procedure.id,
    })),
);

const complaint = ref('');
const history = ref('');
const medications = ref('');
const allergies = ref('');
const notes = ref('');
const items = ref<FormItem[]>([]);
const selectedTooth = ref<string | null>(null);
const noTooth = ref(false);
const procedureId = ref<number | null>(null);
const itemNote = ref('');
const snapshot = ref('');
const concluding = ref(false);

const locked = computed(() => !props.editing);

const title = computed(() => {
    if (!props.editing) {
        return 'Visualizar avaliação';
    }

    return props.evaluation.status === 'draft'
        ? 'Avaliação em rascunho'
        : 'Editar avaliação concluída';
});

const markedTeeth = computed(() =>
    items.value
        .map((item) => item.tooth)
        .filter((tooth): tooth is string => tooth !== null),
);

const targetLabel = computed(() => {
    if (noTooth.value) {
        return 'Geral';
    }

    if (selectedTooth.value) {
        return `Dente ${selectedTooth.value}`;
    }

    return 'Nenhum dente selecionado';
});

const dirty = computed(() => snapshot.value !== currentSnapshot());

watch(
    () => props.evaluation,
    (evaluation) => {
        complaint.value = evaluation.complaint ?? '';
        history.value = evaluation.history ?? '';
        medications.value = evaluation.medications ?? '';
        allergies.value = evaluation.allergies ?? '';
        notes.value = evaluation.notes ?? '';
        items.value = evaluation.items.map((item) => ({
            key: String(item.id),
            procedureId: item.procedure.id,
            tooth: item.tooth,
            note: item.note ?? '',
            procedureName: item.procedure.name,
            specialty: item.procedure.specialty,
        }));
        selectedTooth.value = null;
        noTooth.value = false;
        procedureId.value = null;
        itemNote.value = '';
        snapshot.value = currentSnapshot();
    },
    { immediate: true },
);

function currentSnapshot() {
    return JSON.stringify({
        complaint: complaint.value,
        history: history.value,
        medications: medications.value,
        allergies: allergies.value,
        notes: notes.value,
        items: items.value.map((item) => ({
            procedureId: item.procedureId,
            tooth: item.tooth,
            note: item.note,
        })),
    });
}

function payload(complete: boolean): ClinicalEvaluationPayload {
    return {
        complaint: complaint.value.trim() || null,
        history: history.value.trim() || null,
        medications: medications.value.trim() || null,
        allergies: allergies.value.trim() || null,
        notes: notes.value.trim() || null,
        complete,
        items: items.value.map((item) => ({
            procedure_id: item.procedureId,
            tooth: item.tooth,
            note: item.note.trim() || null,
        })),
    };
}

function selectTooth(tooth: string) {
    selectedTooth.value = tooth;
    noTooth.value = false;
}

function toggleNoTooth() {
    noTooth.value = !noTooth.value;
    selectedTooth.value = null;
}

function addItem() {
    const selectedProcedureId = Number(procedureId.value);

    if (!selectedProcedureId || (!selectedTooth.value && !noTooth.value)) {
        return;
    }

    const procedure = props.procedures.find(
        (item) => item.id === selectedProcedureId,
    );

    if (!procedure) {
        return;
    }

    const tooth = noTooth.value ? null : selectedTooth.value;
    const duplicate = items.value.some(
        (item) => item.procedureId === procedure.id && item.tooth === tooth,
    );

    if (duplicate) {
        toast.error('Esse procedimento já está marcado nesse dente.');
        return;
    }

    items.value.push({
        key: `local-${Date.now()}`,
        procedureId: procedure.id,
        tooth,
        note: itemNote.value.trim(),
        procedureName: procedure.name,
        specialty: procedure.specialty,
    });

    procedureId.value = null;
    itemNote.value = '';
}

function removeItem(key: string) {
    items.value = items.value.filter((item) => item.key !== key);
}

function save(complete: boolean) {
    const requiresComplaint =
        complete || props.evaluation.status === 'completed';

    if (requiresComplaint && !complaint.value.trim()) {
        toast.error(
            complete
                ? 'A queixa principal é obrigatória para concluir a avaliação.'
                : 'A queixa principal é obrigatória.',
        );
        return;
    }

    concluding.value = complete;
    emit('save', payload(complete));
}

watch(
    () => props.saving,
    (saving) => {
        if (!saving) {
            concluding.value = false;
        }
    },
);

function requestClose() {
    if (
        dirty.value &&
        !window.confirm('Há alterações sem salvar. Deseja sair?')
    ) {
        return;
    }

    emit('close');
}
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                :title="title"
                :subtitle="`${evaluation.date} ${evaluation.time} · ${evaluation.author ?? 'Não informado'} · ${items.length} ${items.length === 1 ? 'procedimento' : 'procedimentos'}`"
            />

            <div class="min-h-0 flex-1 space-y-8 overflow-y-auto px-6 py-5">
                <div
                    v-if="!editing && evaluation.status === 'completed'"
                    class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600"
                >
                    Avaliação concluída fica só para consulta. Uma nova
                    avaliação copia esta anamnese e abre o odontograma vazio.
                </div>

                <div
                    v-else-if="copiedFrom"
                    class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800"
                >
                    Anamnese copiada da avaliação de {{ copiedFrom }}. Ajuste o
                    que mudou. O odontograma mostra apenas o plano desta data.
                </div>

                <section class="space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">
                        Anamnese clínica
                    </h2>

                    <BaseTextarea
                        v-model="complaint"
                        label="Queixa principal"
                        :rows="2"
                        :disabled="locked"
                    />
                    <BaseTextarea
                        v-model="history"
                        label="História"
                        :rows="3"
                        :disabled="locked"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <BaseInput
                            v-model="medications"
                            label="Medicamentos"
                            :disabled="locked"
                        />
                        <BaseInput
                            v-model="allergies"
                            label="Alergias"
                            :disabled="locked"
                        />
                    </div>

                    <BaseTextarea
                        v-model="notes"
                        label="Observações clínicas"
                        :rows="2"
                        :disabled="locked"
                    />
                </section>

                <section class="space-y-4 border-t border-gray-200 pt-8">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            Odontograma
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Plano desta data. O dente com fundo azul-claro já tem
                            procedimento. O preenchido é o dente selecionado.
                        </p>
                    </div>

                    <PatientOdontogram
                        :marked="markedTeeth"
                        :selected="selectedTooth"
                        :no-tooth="noTooth"
                        :locked="locked"
                        @select="selectTooth"
                        @toggle-no-tooth="toggleNoTooth"
                    />

                    <div v-if="!locked" class="space-y-3">
                        <p class="text-sm font-medium text-gray-700">
                            {{ targetLabel }}
                        </p>

                        <div
                            class="flex w-full flex-col gap-3 lg:flex-row lg:items-end"
                        >
                            <div class="w-full min-w-0 lg:flex-1">
                                <AppMultiselect
                                    v-model="procedureId"
                                    :options="procedureOptions"
                                    field-label="Procedimento"
                                    label="label"
                                    value-prop="value"
                                    :searchable="true"
                                    :close-on-select="true"
                                    :can-clear="true"
                                    :append-to-body="true"
                                    placeholder="Selecione o procedimento"
                                />
                            </div>

                            <div class="w-full min-w-0 lg:flex-1">
                                <BaseInput
                                    v-model="itemNote"
                                    label="Observação"
                                    placeholder="Opcional"
                                />
                            </div>

                            <Button
                                variant="outline"
                                class="cursor-pointer lg:shrink-0"
                                :disabled="
                                    !procedureId || (!selectedTooth && !noTooth)
                                "
                                @click="addItem"
                            >
                                Adicionar
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="items.length === 0"
                        class="text-sm text-gray-500"
                    >
                        Nenhum procedimento marcado nesta avaliação.
                    </div>

                    <div
                        v-else
                        class="divide-y divide-gray-100 rounded-xl border border-gray-200"
                    >
                        <div
                            v-for="item in items"
                            :key="item.key"
                            class="flex items-start justify-between gap-4 px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ item.tooth ?? 'Geral' }} ·
                                    {{ item.procedureName }}
                                </p>
                                <p class="text-sm text-gray-500">
                                    {{ item.specialty ?? 'Sem especialidade' }}
                                    <template v-if="item.note">
                                        · {{ item.note }}
                                    </template>
                                </p>
                            </div>

                            <button
                                v-if="!locked"
                                type="button"
                                title="Remover"
                                class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-red-600 transition hover:bg-red-50 hover:text-red-700"
                                @click="removeItem(item.key)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <div
                class="flex shrink-0 justify-end gap-2 border-t border-gray-200 bg-white p-4"
            >
                <CancelButton
                    :label="locked ? 'Fechar' : 'Cancelar'"
                    @click="requestClose"
                />
                <div
                    v-if="!locked"
                    :class="{
                        'pointer-events-none opacity-60': saving && concluding,
                    }"
                >
                    <SaveButton
                        :loading="saving && !concluding"
                        @click="save(false)"
                    />
                </div>
                <button
                    v-if="!locked && evaluation.status === 'draft'"
                    type="button"
                    class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-green-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-1 focus:outline-none active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="saving"
                    @click="save(true)"
                >
                    <LoadingSpinner
                        v-if="saving && concluding"
                        class="h-4 w-4"
                    />
                    <CheckCircle2 v-else class="h-4 w-4" />
                    {{ saving && concluding ? 'Concluindo...' : 'Concluir' }}
                </button>
            </div>
        </div>
    </div>
</template>
