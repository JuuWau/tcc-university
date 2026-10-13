<template>
    <div
        class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
    >
        <div class="mb-6 border-b border-gray-200 pb-4">
            <h2 class="text-lg font-semibold text-gray-900">
                Histórico de ações
            </h2>

            <p class="text-sm text-gray-500">
                Registro das ações realizadas pelo usuário no sistema
            </p>
        </div>

        <UserActionLogsFilters />

        <div v-if="logs.data.length" class="space-y-3 md:hidden">
            <article
                v-for="log in logs.data"
                :key="log.id"
                class="overflow-hidden rounded-xl border border-gray-200"
            >
                <button
                    type="button"
                    class="flex w-full items-start gap-3 p-4 text-left"
                    @click="toggleLog(log.id)"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold text-gray-900">
                                {{ formatDateBr(log.created_at) }}
                            </p>

                            <span
                                class="rounded-full px-2 py-1 text-xs font-medium"
                                :class="getActionColor(log.action)"
                            >
                                {{ getActionLabel(log.action) }}
                            </span>
                        </div>

                        <p class="mt-2 text-sm break-words text-gray-700">
                            {{ log.description }}
                        </p>

                        <div class="mt-3 grid gap-3">
                            <div>
                                <p class="text-xs font-medium text-gray-400">
                                    Módulo
                                </p>
                                <p
                                    class="mt-1 text-sm break-words text-gray-700"
                                >
                                    {{ log.module }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-400">
                                    Realizado por
                                </p>
                                <p
                                    class="mt-1 text-sm break-words text-gray-700"
                                >
                                    {{
                                        log.user?.name ??
                                        'Usuário não encontrado'
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <ChevronDown
                        class="mt-0.5 h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200"
                        :class="{ 'rotate-180': isExpanded(log.id) }"
                    />
                </button>

                <div
                    v-if="isExpanded(log.id)"
                    class="border-t border-gray-100 bg-gray-50 px-4 py-4"
                >
                    <UserActionLogChanges :changes="log.changes" />
                </div>
            </article>
        </div>

        <div v-if="logs.data.length" class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[56rem] border text-sm">
                <thead class="bg-gray-100 text-gray-600">
                    <tr>
                        <th class="w-44 p-3 text-left">Data</th>
                        <th class="w-48 p-3 text-left">Módulo</th>
                        <th class="w-48 p-3 text-left">Realizado por</th>
                        <th class="w-32 p-3 text-left">Ação</th>
                        <th class="p-3 text-left">Descrição</th>
                        <th class="w-12 p-3"></th>
                    </tr>
                </thead>

                <tbody>
                    <template v-for="log in logs.data" :key="log.id">
                        <tr class="border-t hover:bg-gray-50">
                            <td class="p-3 align-top whitespace-nowrap">
                                {{ formatDateBr(log.created_at) }}
                            </td>
                            <td class="p-3 align-top break-words">
                                {{ log.module }}
                            </td>
                            <td class="p-3 align-top break-words">
                                {{ log.user?.name ?? 'Usuário não encontrado' }}
                            </td>
                            <td class="p-3 align-top">
                                <span
                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                    :class="getActionColor(log.action)"
                                >
                                    {{ getActionLabel(log.action) }}
                                </span>
                            </td>
                            <td class="p-3 align-top break-words">
                                {{ log.description }}
                            </td>
                            <td class="p-3 text-center align-top">
                                <button
                                    type="button"
                                    class="rounded p-1 hover:bg-gray-100"
                                    @click="toggleLog(log.id)"
                                >
                                    <ChevronDown
                                        class="h-4 w-4 transition-transform duration-200 ease-in-out"
                                        :class="{
                                            'rotate-180': isExpanded(log.id),
                                        }"
                                    />
                                </button>
                            </td>
                        </tr>

                        <tr v-if="isExpanded(log.id)">
                            <td colspan="6" class="border-t bg-gray-50 p-4">
                                <UserActionLogChanges :changes="log.changes" />
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <p v-if="!logs.data.length" class="text-sm text-gray-400">
            Nenhuma ação registrada.
        </p>

        <div
            v-if="totalPages > 0"
            class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <p class="text-sm text-gray-600">
                {{ fromTo }}
            </p>

            <div class="flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    :disabled="page <= 1"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="changePage(page - 1)"
                >
                    Anterior
                </button>

                <span class="px-2 text-sm text-gray-600 sm:hidden">
                    {{ page }} / {{ totalPages }}
                </span>

                <template v-for="p in totalPages" :key="p">
                    <button
                        v-if="
                            p === 1 ||
                            p === totalPages ||
                            (p >= page - 2 && p <= page + 2)
                        "
                        type="button"
                        class="hidden rounded-md px-3 py-1.5 text-sm transition sm:inline"
                        :class="
                            p === page
                                ? 'bg-sky-600 text-white shadow'
                                : 'text-gray-600 hover:bg-gray-100'
                        "
                        @click="changePage(p)"
                    >
                        {{ p }}
                    </button>

                    <span
                        v-else-if="p === page - 3 || p === page + 3"
                        class="hidden px-1 sm:inline"
                    >
                        …
                    </span>
                </template>

                <button
                    type="button"
                    :disabled="page >= totalPages"
                    class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                    @click="changePage(page + 1)"
                >
                    Próxima
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useUserActionLogTranslations } from '@/composables/user/useUserActionLogTranslations';
import { UserActionLogsContextKey } from '@/keys/action-logs/userActionLogsKeys';
import UserActionLogChanges from '@/pages/users/components/logs/UserActionLogChanges.vue';
import UserActionLogsFilters from '@/pages/users/components/logs/UserActionLogsFilters.vue';
import { formatDateBr } from '@/src/utils/formatters.js';
import { ChevronDown } from 'lucide-vue-next';
import { inject } from 'vue';

const context = inject(UserActionLogsContextKey);

if (!context) {
    throw new Error('UserActionLogsContext não encontrado');
}

const { logs, page, totalPages, fromTo, toggleLog, isExpanded, changePage } =
    context;

const { getActionLabel, getActionColor } = useUserActionLogTranslations();
</script>
