<script setup lang="ts">
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import { PeriodEditKey, RefreshTableKey } from '@/keys/periods/periodKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import { periodSchema } from '@/schemas/period.schema';
import axios from 'axios';
import { inject, reactive, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

const editModal = inject<any>(PeriodEditKey);

if (!editModal) {
    throw new Error('PeriodEditModal precisa estar dentro do provider');
}

const form = reactive({
    id: null as number | null,
    academic_year: '' as string | null,
    semester: '' as string | null,
    calendar_year: '' as string | null,
});

const errors = reactive({
    academic_year: '',
    semester: '',
    calendar_year: '',
});

const academicYearInput = ref<{ focus: () => void } | null>(null);
const semesterInput = ref<{ focus: () => void } | null>(null);
const calendarYearInput = ref<{ focus: () => void } | null>(null);

const loading = inject(LoadingKey);
const refreshTableRef = inject(RefreshTableKey);

function clearErrors() {
    errors.academic_year = '';
    errors.semester = '';
    errors.calendar_year = '';
}

watch(
    () => editModal.isOpen.value,
    (open) => {
        if (!open) return;

        const period = editModal.period.value;

        if (!period) return;

        form.id = period.id;
        form.academic_year = String(period.academic_year);
        form.semester = String(period.semester);
        form.calendar_year = String(period.calendar_year);

        clearErrors();
    },
);

function close() {
    editModal.isOpen.value = false;
    clearErrors();
}

async function submit() {
    if (!form.id || loading?.value) return;

    clearErrors();

    const result = periodSchema.safeParse({
        academic_year: form.academic_year,
        semester: form.semester,
        calendar_year: form.calendar_year,
    });

    if (!result.success) {
        result.error.issues.forEach((issue) => {
            const field = issue.path[0];

            if (
                field === 'academic_year' ||
                field === 'semester' ||
                field === 'calendar_year'
            ) {
                errors[field] = issue.message;
            }
        });

        const firstError = result.error.issues[0];

        if (firstError.path[0] === 'academic_year') {
            academicYearInput.value?.focus();
        } else if (firstError.path[0] === 'semester') {
            semesterInput.value?.focus();
        } else if (firstError.path[0] === 'calendar_year') {
            calendarYearInput.value?.focus();
        }

        return;
    }

    try {
        loading!.value = true;

        await axios.put(`/periods/${form.id}`, {
            academic_year: form.academic_year,
            semester: form.semester,
            calendar_year: form.calendar_year,
        });

        refreshTableRef?.value?.();

        toast.success('Período atualizado com sucesso');
        close();
    } catch (error: any) {
        toast.error(
            error.response?.data?.message ?? 'Erro ao atualizar período',
        );
    } finally {
        loading!.value = false;
    }
}
</script>

<template>
    <div
        v-if="editModal.isOpen.value"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Editar período"
                subtitle="Atualize o ano e o semestre do período."
            />

            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-4 py-5">
                    <BaseInput
                        ref="academicYearInput"
                        id="academic_year"
                        v-model="form.academic_year"
                        label="Ano acadêmico"
                        type="text"
                        maxlength="1"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        placeholder="Ex: 4º ano"
                        required
                        :error="errors.academic_year"
                    />

                    <BaseInput
                        ref="semesterInput"
                        id="semester"
                        v-model="form.semester"
                        label="Semestre"
                        type="text"
                        maxlength="1"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        placeholder="Ex: 1º semestre"
                        required
                        :error="errors.semester"
                    />

                    <BaseInput
                        ref="calendarYearInput"
                        id="calendar_year"
                        v-model="form.calendar_year"
                        label="Ano calendário"
                        type="text"
                        maxlength="4"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        placeholder="Ex: 2024"
                        required
                        :error="errors.calendar_year"
                    />
                </div>
            </div>

            <FormFooter
                :loading="loading"
                action="save"
                action-label="Salvar"
                @cancel="close"
                @save="submit"
            />
        </div>
    </div>
</template>
