<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { Form, Head } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <AuthLayout>
        <Head title="Confirme seu e-mail" />

        <div class="flex min-h-[70vh] items-center justify-center">
            <div
                class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-xl sm:p-8"
            >
                <div class="mb-6 text-center">
                    <img
                        src="/favicon.png"
                        alt="Acadent"
                        class="mx-auto mb-3 h-10"
                    />

                    <h1 class="text-2xl font-bold text-zinc-800">
                        Confirme seu e-mail
                    </h1>

                    <p class="mt-1 text-sm text-zinc-500">
                        Solicite um link de confirmação e abra-o na sua caixa de
                        entrada para acessar o Acadent.
                    </p>
                </div>

                <div
                    v-if="status === 'verification-link-sent'"
                    role="status"
                    class="mb-5 rounded-lg border border-green-200 bg-green-50 p-3 text-center text-sm font-medium text-green-700"
                >
                    Enviamos o link de confirmação para o e-mail da sua conta.
                </div>

                <Form :action="send()" v-slot="{ processing }">
                    <Button
                        type="submit"
                        :disabled="processing"
                        class="h-11 w-full cursor-pointer rounded-lg bg-sky-600 text-base font-semibold transition-all hover:scale-[1.02] hover:bg-sky-700"
                    >
                        <Spinner v-if="processing" />
                        <Mail v-else aria-hidden="true" />
                        {{
                            status === 'verification-link-sent'
                                ? 'Reenviar link de confirmação'
                                : 'Enviar link de confirmação'
                        }}
                    </Button>
                </Form>

                <div class="mt-6 text-center">
                    <TextLink
                        :href="logout()"
                        as="button"
                        class="cursor-pointer text-sm text-primary"
                    >
                        Sair
                    </TextLink>
                </div>
            </div>
        </div>
    </AuthLayout>
</template>
