<script setup lang="ts">
import { inject } from 'vue';

import { AdminDashboardKey } from '@/keys/dashboards/admin/dashboard';

const dashboard = inject(AdminDashboardKey);

if (!dashboard) {
    throw new Error('AdminDashboardKey não foi fornecido.');
}

const { changePeriod } = dashboard;
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Período</h2>

                <p class="text-xs text-gray-500">
                    Selecione o período para visualizar os dados.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'day'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('day')"
                >
                    Hoje
                </button>

                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'week'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('week')"
                >
                    Esta semana
                </button>

                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'month'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('month')"
                >
                    Este mês
                </button>

                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'year'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('year')"
                >
                    Este ano
                </button>

                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'all'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('all')"
                >
                    Todo o período
                </button>

                <button
                    type="button"
                    class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors"
                    :class="
                        dashboard.period.value === 'custom'
                            ? 'border-sky-500 bg-sky-50 text-sky-700'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                    "
                    @click="changePeriod('custom')"
                >
                    Personalizado
                </button>
            </div>

            <div
                v-if="dashboard.hasCustomPeriod.value"
                class="flex flex-col gap-4 border-t border-gray-100 pt-4 sm:flex-row sm:items-end"
            >
                <div class="flex-1">
                    <label
                        for="start_date"
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Data inicial
                    </label>

                    <input
                        id="start_date"
                        v-model="dashboard.startDate.value"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-sky-500 focus:ring-sky-500"
                    />
                </div>

                <div class="flex-1">
                    <label
                        for="end_date"
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Data final
                    </label>

                    <input
                        id="end_date"
                        v-model="dashboard.endDate.value"
                        type="date"
                        :min="dashboard.startDate.value ?? undefined"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-sky-500 focus:ring-sky-500"
                    />
                </div>

                <div class="sm:w-auto">
                    <button
                        type="button"
                        class="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium whitespace-nowrap text-white transition-colors hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto cursor-pointer"
                        :disabled="!dashboard.canApplyCustomPeriod.value"
                        @click="dashboard.loadDashboard()"
                    >
                        Aplicar período
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
