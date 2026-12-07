<script setup lang="ts">
import BaseInput from '@/components/inputs/BaseInput.vue';
import { useAttendanceClinics } from '@/composables/attendance-clinics/useAttendanceClinics.js';
import { AttendanceManagementKey } from '@/keys/attendance/attendanceManagementKeys';
import AppLayout from '@/layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { provide, ref } from 'vue';
import AttendanceClinicCard from './components/AttendanceClinicCard.vue';
import AttendanceReopenings from './components/AttendanceReopenings.vue';

defineProps<{ canReviewReopenings: boolean }>();

const tabs = [
    { key: 'clinics', label: 'Clínicas' },
    { key: 'reopenings', label: 'Solicitações de reabertura' },
] as const;
const activeTab = ref<(typeof tabs)[number]['key']>('clinics');

const { loading, clinicsRef, search, page, totalPages, fromTo, goToPage } =
    useAttendanceClinics();

function goManageClinic(clinicId: number) {
    router.visit(`/attendance/clinics/${clinicId}`, {
        preserveScroll: true,
    });
}

provide(AttendanceManagementKey, {
    clinics: clinicsRef,
    goManageClinic,
});
</script>

<template>
    <AppLayout>
        <div class="space-y-6 p-6">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div class="pb-4">
                    <h1
                        class="text-xl font-semibold tracking-tight text-gray-900"
                    >
                        Controle de Presença
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        {{
                            activeTab === 'reopenings'
                                ? 'Analise os pedidos para reabrir chamadas de sessões anteriores.'
                                : 'Selecione uma clínica para gerenciar a presença dos alunos.'
                        }}
                    </p>
                </div>

                <nav
                    v-if="canReviewReopenings"
                    aria-label="Controle de presença"
                    class="mb-4 flex flex-wrap gap-2 rounded-2xl bg-gray-100 p-1"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        :aria-pressed="activeTab === tab.key"
                        class="cursor-pointer rounded-xl px-4 py-2 text-sm font-medium transition"
                        :class="
                            activeTab === tab.key
                                ? 'bg-white text-sky-600 shadow'
                                : 'text-gray-500 hover:text-gray-700'
                        "
                        @click="activeTab = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </nav>

                <AttendanceReopenings
                    v-if="canReviewReopenings && activeTab === 'reopenings'"
                />

                <template v-else>
                    <div class="relative w-full border-b border-gray-200 pb-4">
                        <div class="min-w-0 flex-1">
                            <div class="relative">
                                <BaseInput
                                    v-model="search"
                                    type="text"
                                    placeholder="Pesquise a clínica pelo nome..."
                                    :icon="Search"
                                />
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="loading"
                        class="mt-4 rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
                    >
                        Carregando clínicas...
                    </div>

                    <div
                        v-else-if="!clinicsRef.length"
                        class="mt-4 rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
                    >
                        Nenhuma clínica disponível para gerenciamento de
                        comparecimento.
                    </div>

                    <div
                        v-else
                        class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <AttendanceClinicCard
                            v-for="clinic in clinicsRef"
                            :key="clinic.clinic_id"
                            :clinic="clinic"
                        />
                    </div>

                    <div
                        v-if="!loading && totalPages > 0"
                        class="mt-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-sm text-gray-600">
                            {{ fromTo }}
                        </p>

                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                :disabled="page <= 1 || loading"
                                @click="goToPage(page - 1)"
                                class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                            >
                                Anterior
                            </button>

                            <template v-for="p in totalPages" :key="p">
                                <button
                                    v-if="
                                        p === 1 ||
                                        p === totalPages ||
                                        (p >= page - 2 && p <= page + 2)
                                    "
                                    type="button"
                                    :disabled="loading"
                                    @click="goToPage(p)"
                                    :class="[
                                        'rounded-md px-3 py-1.5 text-sm transition',
                                        p === page
                                            ? 'bg-sky-600 text-white shadow'
                                            : 'text-gray-600 hover:bg-gray-100',
                                    ]"
                                >
                                    {{ p }}
                                </button>

                                <span
                                    v-else-if="p === page - 3 || p === page + 3"
                                    class="px-1"
                                >
                                    …
                                </span>
                            </template>

                            <button
                                type="button"
                                :disabled="page >= totalPages || loading"
                                @click="goToPage(page + 1)"
                                class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                            >
                                Próxima
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </AppLayout>
</template>
