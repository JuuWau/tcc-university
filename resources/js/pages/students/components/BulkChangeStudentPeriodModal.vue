<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import { formatPeriodLabel } from '@/src/utils/formatters';
import { findCurrentStudentPeriod } from '@/src/utils/studentPeriods';
import type { AppPageProps } from '@/types';
import type {
    Student,
    StudentPeriodExitReasonOption,
} from '@/types/student/student';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

const props = defineProps<{
    isOpen: boolean;
    students: Student[];
    periods: Array<{
        id: number;
        academic_year: string;
        semester: string;
        calendar_year: string;
    }>;
}>();

const emit = defineEmits<{ close: []; updated: [] }>();
const page =
    usePage<
        AppPageProps<{ periodExitReasons: StudentPeriodExitReasonOption[] }>
    >();
const targetPeriod = ref<number | null>(null);
const periodChangeReason = ref<string | null>(null);
const periodChangeReasonError = ref('');
const loading = ref(false);

const requiresPeriodChangeReason = computed(
    () =>
        targetPeriod.value !== null &&
        props.students.some((student) => {
            const currentPeriod = findCurrentStudentPeriod(student.periods);
            return currentPeriod && currentPeriod.id !== targetPeriod.value;
        }),
);

watch(targetPeriod, () => {
    periodChangeReason.value = null;
    periodChangeReasonError.value = '';
});

function close() {
    targetPeriod.value = null;
    emit('close');
}

async function submit() {
    if (!targetPeriod.value || loading.value) return;
    periodChangeReasonError.value = '';
    if (requiresPeriodChangeReason.value && !periodChangeReason.value) {
        periodChangeReasonError.value =
            'Selecione o motivo da mudança de período.';
        return;
    }

    loading.value = true;
    try {
        await axios.patch('/students/bulk-period', {
            student_ids: props.students.map((student) => student.id),
            period: targetPeriod.value,
            period_change_reason: requiresPeriodChangeReason.value
                ? periodChangeReason.value
                : undefined,
        });
        toast.success('Período dos estudantes atualizado com sucesso');
        targetPeriod.value = null;
        emit('updated');
    } catch (error: unknown) {
        const response = axios.isAxiosError<{
            message?: string;
            errors?: { period_change_reason?: string[] };
        }>(error)
            ? error.response?.data
            : undefined;
        periodChangeReasonError.value =
            response?.errors?.period_change_reason?.[0] ?? '';
        toast.error(
            response?.message ?? 'Erro ao mudar período dos estudantes',
        );
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Mudar período dos estudantes"
                subtitle="Selecione o período para os estudantes selecionados."
            />
            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-4 py-5">
                    <AppMultiselect
                        v-model="targetPeriod"
                        :options="
                            periods.map((period) => ({
                                ...period,
                                name: formatPeriodLabel(period),
                            }))
                        "
                        field-label="Novo período"
                        label="name"
                        value-prop="id"
                        placeholder="Selecione o novo período"
                        :searchable="true"
                        :can-clear="true"
                        :append-to-body="true"
                    />
                    <AppMultiselect
                        v-if="requiresPeriodChangeReason"
                        v-model="periodChangeReason"
                        :options="page.props.periodExitReasons"
                        field-label="Motivo da mudança de período"
                        label="label"
                        value-prop="value"
                        placeholder="Selecione o motivo"
                        :append-to-body="true"
                        required
                        :error="periodChangeReasonError"
                    />
                    <p
                        v-if="requiresPeriodChangeReason"
                        class="text-sm text-gray-600"
                    >
                        As inscrições e os agendamentos futuros do período
                        anterior serão cancelados para os estudantes que mudarem
                        de período.
                    </p>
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
