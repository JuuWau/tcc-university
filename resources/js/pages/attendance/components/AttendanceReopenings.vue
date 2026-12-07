<script setup lang="ts">
import TablePagination from '@/components/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { useAttendance } from '@/composables/attendance/useAttendance';
import { formatDateTimeBr } from '@/src/utils/formatters';
import type {
    AttendanceReopening,
    AttendanceReopeningStatus,
} from '@/types/attendance/attendance';
import type { PaginationMeta } from '@/types/pagination';
import axios from 'axios';
import { Check, X } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';

const { loadReopenings, reviewReopening } = useAttendance();
const requests = ref<AttendanceReopening[]>([]);
const pagination = ref<PaginationMeta | null>(null);
const views = [
    { key: 'pending', label: 'Pendentes' },
    { key: 'history', label: 'Histórico' },
] as const;
const view = ref<(typeof views)[number]['key']>('pending');
const loading = ref(true);
const failed = ref(false);
const reviewing = ref<number | null>(null);

const statusLabels: Record<AttendanceReopeningStatus, string> = {
    pending: 'Aguardando análise',
    approved: 'Liberada',
    rejected: 'Recusada',
    expired: 'Prazo encerrado',
};

async function load(page = 1) {
    loading.value = true;
    failed.value = false;

    try {
        const response = await loadReopenings(view.value, page);
        requests.value = response.data;
        pagination.value = response.meta;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

function changeView(next: 'pending' | 'history') {
    if (view.value === next) return;
    view.value = next;
    void load();
}

async function review(id: number, decision: 'approved' | 'rejected') {
    if (reviewing.value !== null) return;
    reviewing.value = id;

    try {
        const { message } = await reviewReopening(id, decision);
        toast.success(message);

        const currentPage = pagination.value?.current_page ?? 1;
        await load(
            requests.value.length === 1
                ? Math.max(1, currentPage - 1)
                : currentPage,
        );
    } catch (error) {
        const response = axios.isAxiosError(error) ? error.response : null;
        toast.error(
            response?.data?.errors?.decision?.[0] ??
                response?.data?.message ??
                'Não foi possível analisar a solicitação.',
        );
        if (response?.status === 409) await load();
    } finally {
        reviewing.value = null;
    }
}

onMounted(() => load());
</script>

<template>
    <section class="space-y-4" aria-label="Solicitações de reabertura">
        <nav
            aria-label="Situação das solicitações"
            class="flex flex-wrap gap-1 rounded-full bg-gray-100 p-1 sm:inline-flex"
        >
            <button
                v-for="option in views"
                :key="option.key"
                type="button"
                :aria-pressed="view === option.key"
                :disabled="loading || reviewing !== null"
                class="cursor-pointer rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition-all disabled:cursor-not-allowed disabled:opacity-50"
                :class="
                    view === option.key
                        ? 'bg-white text-gray-900 shadow'
                        : 'text-gray-500 hover:text-gray-900'
                "
                @click="changeView(option.key)"
            >
                {{ option.label }}
            </button>
        </nav>

        <p v-if="loading" role="status" class="text-sm text-gray-600">
            Carregando solicitações…
        </p>
        <div
            v-else-if="failed"
            role="alert"
            class="flex flex-wrap items-center gap-2 text-sm text-red-700"
        >
            Não foi possível carregar as solicitações.
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="load(pagination?.current_page ?? 1)"
                >Tentar novamente</Button
            >
        </div>
        <p
            v-else-if="!requests.length"
            class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-600"
        >
            {{
                view === 'pending'
                    ? 'Nenhuma solicitação pendente.'
                    : 'Nenhuma solicitação analisada.'
            }}
        </p>

        <template v-else>
            <article
                v-for="request in requests"
                :key="request.id"
                class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="font-semibold text-gray-900">
                            {{ request.professor ?? 'Professor removido' }}
                        </h2>
                        <p class="text-sm text-gray-600">
                            {{ request.clinic ?? 'Clínica indisponível' }} ·
                            {{ request.period ?? 'Período indisponível' }}
                        </p>
                        <p class="mt-1 text-sm text-gray-700">
                            {{ request.date }} · {{ request.start_time }} às
                            {{ request.end_time }}
                        </p>
                    </div>
                    <span
                        class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700"
                        >{{ statusLabels[request.status] }}</span
                    >
                </div>

                <div class="text-sm text-gray-700">
                    <p class="font-medium">{{ request.reason }}</p>
                    <p
                        v-if="request.details"
                        class="mt-1 break-words whitespace-pre-wrap"
                    >
                        {{ request.details }}
                    </p>
                </div>

                <div
                    class="flex flex-wrap items-end justify-between gap-3 border-t border-gray-200 pt-3"
                >
                    <div class="space-y-1 text-xs text-gray-600">
                        <p>
                            Solicitada em
                            {{ formatDateTimeBr(request.requested_at) }}
                        </p>
                        <p v-if="request.reviewed_at">
                            Analisada em
                            {{ formatDateTimeBr(request.reviewed_at) }} por
                            {{ request.reviewer ?? 'Usuário removido' }}
                        </p>
                        <p v-if="request.expires_at">
                            Liberação até
                            {{ formatDateTimeBr(request.expires_at) }}
                        </p>
                    </div>
                    <div
                        v-if="request.status === 'pending'"
                        class="flex flex-wrap gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="cursor-pointer"
                            :disabled="reviewing !== null"
                            @click="review(request.id, 'rejected')"
                        >
                            <X aria-hidden="true" />
                            Recusar
                        </Button>
                        <Button
                            type="button"
                            class="cursor-pointer bg-sky-600 hover:bg-sky-700"
                            :disabled="reviewing !== null"
                            @click="review(request.id, 'approved')"
                        >
                            <Check aria-hidden="true" />
                            Aprovar por 24 horas
                        </Button>
                    </div>
                </div>
            </article>

            <TablePagination
                v-if="pagination"
                label="Solicitações de reabertura"
                :pagination="pagination"
                :loading="loading || reviewing !== null"
                @change-page="load"
            />
        </template>
    </section>
</template>
