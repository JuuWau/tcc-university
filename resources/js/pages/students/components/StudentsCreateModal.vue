<script setup lang="ts">
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import { StudentCreateKey, RefreshTableKey } from '@/keys/students/studentKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import { studentSchema } from '@/schemas/student.schema';
import type { AppPageProps } from '@/types';
import type { Period } from '@/types/period';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { inject, reactive, ref } from 'vue';
import { toast } from 'vue3-toastify';
import StudentPeriodFields from './StudentPeriodFields.vue';

const createModal = inject<any>(StudentCreateKey);

const refreshTableRef = inject<{ value: (() => void) | null }>(RefreshTableKey);

const loading = inject(LoadingKey);

const page = usePage<AppPageProps<{ periods: Period[] }>>();

if (!createModal) {
    throw new Error('StudentCreateModal precisa estar dentro do provider');
}

const form = reactive({
    name: '' as string | null,
    registration: '' as string | null,
    email: '' as string | null,
    period: null as number | null,
});

const errors = reactive({
    name: '',
    registration: '',
    email: '',
    period: '',
});

const nameInput = ref<{ focus: () => void } | null>(null);
const registrationInput = ref<{ focus: () => void } | null>(null);
const emailInput = ref<{ focus: () => void } | null>(null);
const periodInput = ref<{ focus: () => void } | null>(null);

function clearErrors() {
    errors.name = '';
    errors.registration = '';
    errors.email = '';
    errors.period = '';
}

function close() {
    createModal.isOpen.value = false;

    form.name = null;
    form.registration = null;
    form.email = null;
    form.period = null;

    clearErrors();
}

async function submit() {
    if (loading?.value) return;

    clearErrors();

    const result = studentSchema.safeParse(form);

    if (!result.success) {
        result.error.issues.forEach((issue) => {
            const field = issue.path[0];

            if (
                field === 'name' ||
                field === 'registration' ||
                field === 'email' ||
                field === 'period'
            ) {
                errors[field] = issue.message;
            }
        });

        const firstError = result.error.issues[0];

        if (firstError.path[0] === 'name') {
            nameInput.value?.focus();
        } else if (firstError.path[0] === 'registration') {
            registrationInput.value?.focus();
        } else if (firstError.path[0] === 'email') {
            emailInput.value?.focus();
        } else if (firstError.path[0] === 'period') {
            periodInput.value?.focus();
        }

        return;
    }

    try {
        if (loading) loading.value = true;

        await axios.post('/students', {
            name: form.name,
            registration: form.registration,
            email: form.email,
            period: form.period,
        });

        toast.success('Enviado convite para o aluno com sucesso!');

        close();

        refreshTableRef?.value?.();
    } catch (error: any) {
        toast.error(
            error.response?.data?.message ?? 'Erro ao criar aluno',
        );
    } finally {
        if (loading) loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="createModal.isOpen.value"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow"
        >
            <FormHeader
                title="Novo aluno"
                subtitle="Preencha os dados para cadastrar um novo aluno."
            />

            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-4 py-4">
                    <BaseInput
                        ref="nameInput"
                        v-model="form.name"
                        label="Nome completo"
                        type="text"
                        maxlength="50"
                        placeholder="Escreva o nome completo do aluno"
                        required
                        :error="errors.name"
                    />

                    <BaseInput
                        ref="registrationInput"
                        v-model="form.registration"
                        label="Registro do aluno"
                        type="text"
                        maxlength="20"
                        placeholder="Escreva o registro do aluno"
                        required
                        :error="errors.registration"
                    />

                    <BaseInput
                        ref="emailInput"
                        v-model="form.email"
                        label="Email do aluno"
                        type="email"
                        maxlength="50"
                        placeholder="Escreva o email do aluno"
                        required
                        :error="errors.email"
                    />

                    <StudentPeriodFields
                        ref="periodInput"
                        v-model="form.period"
                        :periods="page.props.periods"
                        placeholder="Selecione o período do aluno"
                        required
                        :error="errors.period"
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
