<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import BaseTextarea from '@/components/inputs/BaseTextarea.vue';
import { useAttendance } from '@/composables/attendance/useAttendance';
import { createAttendanceReopeningSchema } from '@/schemas/attendanceReopening.schema';
import axios from 'axios';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{
    slotId: number;
    sessionLabel: string;
    reasons: Record<string, string>;
}>();

const emit = defineEmits<{ close: []; submitted: [message: string] }>();
const { requestReopening } = useAttendance();
const form = reactive({ reason: null as string | null, details: '' });
const sending = ref(false);
const error = ref('');
const errors = reactive({ reason: '', details: '' });
const schema = computed(() => createAttendanceReopeningSchema(props.reasons));
const reasonOptions = computed(() =>
    Object.entries(props.reasons).map(([value, label]) => ({ value, label })),
);

function close() {
    if (!sending.value) emit('close');
}

async function submit() {
    if (sending.value) return;

    error.value = '';
    errors.reason = '';
    errors.details = '';
    const validation = schema.value.safeParse(form);

    if (!validation.success) {
        for (const issue of validation.error.issues) {
            const field = issue.path[0];

            if (field === 'reason' || field === 'details') {
                errors[field] ||= issue.message;
            }
        }
        return;
    }

    sending.value = true;

    try {
        const { message } = await requestReopening(
            props.slotId,
            validation.data.reason,
            validation.data.details,
        );
        emit('submitted', message);
    } catch (failure) {
        const data = axios.isAxiosError(failure)
            ? failure.response?.data
            : null;
        errors.reason = data?.errors?.reason?.[0] ?? '';
        errors.details = data?.errors?.details?.[0] ?? '';
        if (!errors.reason && !errors.details) {
            error.value =
                data?.message ?? 'Não foi possível enviar a solicitação.';
        }
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @click.self="close"
        @keydown.esc.stop="close"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white"
            role="dialog"
            aria-modal="true"
            aria-label="Solicitar reabertura"
        >
            <FormHeader title="Solicitar reabertura" :subtitle="sessionLabel" />

            <form
                class="min-h-0 flex-1 overflow-y-auto px-6"
                novalidate
                @submit.prevent="submit"
            >
                <div class="space-y-4 py-4">
                    <AppMultiselect
                        v-model="form.reason"
                        :options="reasonOptions"
                        field-label="Motivo"
                        placeholder="Selecione um motivo"
                        label="label"
                        value-prop="value"
                        :append-to-body="true"
                        :searchable="false"
                        :can-clear="false"
                        :close-on-select="true"
                        :disabled="sending"
                        :error="errors.reason"
                        :aria="{ 'aria-label': 'Motivo' }"
                        required
                    />

                    <BaseTextarea
                        id="attendance-reopening-details"
                        v-model="form.details"
                        :label="
                            form.reason === 'other'
                                ? 'Detalhes'
                                : 'Detalhes (opcional)'
                        "
                        placeholder="Descreva o motivo da reabertura"
                        :required="form.reason === 'other'"
                        :disabled="sending"
                        :maxlength="1000"
                        :error="errors.details"
                    />

                    <p v-if="error" role="alert" class="text-sm text-red-700">
                        {{ error }}
                    </p>
                </div>
            </form>

            <FormFooter :loading="sending" @cancel="close" @save="submit" />
        </div>
    </div>
</template>
