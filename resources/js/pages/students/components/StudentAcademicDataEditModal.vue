<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import { StudentTabContextKey } from '@/keys/students/studentKeys';
import { studentAcademicDataEditSchema } from '@/schemas/studentAcademicDataEdit.shema';
import { formatPeriodLabel } from '@/src/utils/formatters';
import { findCurrentStudentPeriod } from '@/src/utils/studentPeriods';
import type { AppPageProps } from '@/types';
import type { Period } from '@/types/period';
import type {
    Student,
    StudentPeriodExitReasonOption,
} from '@/types/student/student';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, inject, reactive, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

const context = inject(StudentTabContextKey);

if (!context) {
    throw new Error('StudentsEditModal must be used inside StudentTab');
}

const page = usePage<
    AppPageProps<{
        periods: Period[];
        periodExitReasons: StudentPeriodExitReasonOption[];
    }>
>();

const student = computed(() => context.student.value);

const academicDataEditModalOpen = context.academicDataEditModalOpen;

const periodsOptions = computed(() =>
    page.props.periods.map((p) => ({
        label: formatPeriodLabel(p),
        value: p.id,
    })),
);

const emit = defineEmits<{
    updated: [];
}>();

const loading = ref(false);

const form = reactive({
    registration: '' as string,
    period: null as number | null,
    period_change_reason: null as string | null,
});

const currentPeriodId = computed(
    () => findCurrentStudentPeriod(student.value.periods)?.id,
);
const requiresPeriodChangeReason = computed(
    () =>
        currentPeriodId.value !== undefined &&
        form.period !== null &&
        form.period !== currentPeriodId.value,
);

const errors = reactive({
    registration: '',
    period: '',
    period_change_reason: '',
});

const registrationInput = ref<{ focus: () => void } | null>(null);

const periodInput = ref<{ focus: () => void } | null>(null);

function clearErrors() {
    errors.registration = '';
    errors.period = '';
    errors.period_change_reason = '';
}

watch(
    () => form.period,
    () => {
        form.period_change_reason = null;
        errors.period_change_reason = '';
    },
);

watch(
    () => academicDataEditModalOpen.value,
    (isOpen) => {
        if (isOpen && student.value) {
            clearErrors();

            form.registration = student.value.registration ?? '';

            form.period = currentPeriodId.value ?? null;
            form.period_change_reason = null;
        }
    },
);

function close() {
    academicDataEditModalOpen.value = false;

    clearErrors();
}

async function submit() {
    if (loading.value) return;

    clearErrors();

    const result = studentAcademicDataEditSchema.safeParse({
        registration: form.registration,
        period: form.period ?? undefined,
    });

    if (!result.success) {
        result.error.issues.forEach((issue) => {
            const field = issue.path[0];

            if (field === 'registration' || field === 'period') {
                errors[field] = issue.message;
            }
        });

        const firstError = result.error.issues[0];

        if (firstError.path[0] === 'registration') {
            registrationInput.value?.focus();
        } else if (firstError.path[0] === 'period') {
            periodInput.value?.focus();
        }

        return;
    }

    if (requiresPeriodChangeReason.value && !form.period_change_reason) {
        errors.period_change_reason =
            'Selecione o motivo da mudança de período.';
        return;
    }

    try {
        loading.value = true;

        const { data } = await axios.patch<{
            message: string;
            student: Student;
        }>(`/students/${student.value.id}/academic-data`, {
            ...result.data,
            period_change_reason: requiresPeriodChangeReason.value
                ? form.period_change_reason
                : undefined,
        });

        toast.success(data.message ?? 'Dados atualizados com sucesso');

        emit('updated');

        close();
    } catch (err: unknown) {
        const response = axios.isAxiosError<{
            message?: string;
            errors?: { period_change_reason?: string[] };
        }>(err)
            ? err.response?.data
            : undefined;
        errors.period_change_reason =
            response?.errors?.period_change_reason?.[0] ?? '';
        toast.error(response?.message ?? 'Erro ao atualizar dados do aluno');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="academicDataEditModalOpen"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Editar dados acadêmicos do aluno"
                subtitle="Atualize as informações acadêmicas do aluno."
            />

            <form
                class="min-h-0 flex-1 overflow-y-auto px-6"
                @submit.prevent="submit"
            >
                <div class="space-y-4 py-5">
                    <BaseInput
                        ref="registrationInput"
                        v-model="form.registration"
                        label="Registro acadêmico"
                        type="text"
                        maxlength="255"
                        placeholder="Registro acadêmico"
                        required
                        :error="errors.registration"
                    />

                    <AppMultiselect
                        ref="periodInput"
                        v-model="form.period"
                        :options="periodsOptions"
                        field-label="Período"
                        label="label"
                        value-prop="value"
                        :searchable="true"
                        :close-on-select="true"
                        :can-clear="true"
                        :append-to-body="true"
                        placeholder="Selecione o período"
                        required
                        :error="errors.period"
                    />

                    <AppMultiselect
                        v-if="requiresPeriodChangeReason"
                        v-model="form.period_change_reason"
                        :options="page.props.periodExitReasons"
                        field-label="Motivo da mudança de período"
                        label="label"
                        value-prop="value"
                        placeholder="Selecione o motivo"
                        :append-to-body="true"
                        required
                        :error="errors.period_change_reason"
                    />
                </div>
            </form>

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
