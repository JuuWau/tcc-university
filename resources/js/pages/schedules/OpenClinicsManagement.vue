<script setup lang="ts">
import CreateButton from '@/components/buttons/CreateButton.vue';
import BaseInput from '@/components/inputs/BaseInput.vue';
import { useOpenClinics } from '@/composables/schedules/useOpenClinicsManagement';
import {
    OpenClinicsManagementKey,
    type OpenClinicRow,
} from '@/keys/schedules/openClinicsManagementKeys';
import AppLayout from '@/layouts/AppLayout.vue';
import OpenClinicCard from '@/pages/schedules/components/OpenClinicCard.vue';
import type { ClinicScheduleStatus } from '@/types/schedule/openClinicSchedules';
import { router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { onMounted, provide, ref, watch } from 'vue';

const props = defineProps<{
    clinics: OpenClinicRow[];
}>();

const clinicsRef = ref<OpenClinicRow[]>([...(props.clinics ?? [])]);

const {
    clinics: visibleClinics,
    search,
    page,
    totalPages,
    fromTo,
    loadClinics,
    goToPage,
} = useOpenClinics();

onMounted(() => {
    loadClinics();
});

watch(
    () => props.clinics,
    (next) => {
        clinicsRef.value = [...(next ?? [])];
    },
    { deep: true },
);

function goManageClinic(clinicId: number, status: ClinicScheduleStatus) {
    router.get(`/schedules/open-clinics/${clinicId}`, { schedule_status: status }, {
        preserveScroll: true,
    });
}

function goOpenSchedule() {
    router.visit('/schedules/open-schedule', {
        preserveScroll: true,
    });
}

provide(OpenClinicsManagementKey, {
    clinics: clinicsRef,
    goManageClinic,
    goOpenSchedule,
});
</script>

<template>
    <AppLayout>
        <div class="space-y-6 p-6">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div
                    class="flex flex-col gap-3 pb-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h1
                            class="text-xl font-semibold tracking-tight text-gray-900"
                        >
                            Gerenciar agendas das clínicas
                        </h1>
                        <p class="text-sm text-gray-500">
                            Consulte as agendas cadastradas por clínica.
                        </p>
                    </div>
                    <CreateButton
                        icon="Plus"
                        label="Abrir novas agendas"
                        @click="goOpenSchedule"
                    />
                </div>

                <div class="relative w-full border-b border-gray-200 pb-4">
                    <div class="pb-4">
                        <div class="relative">
                            <BaseInput
                                v-model="search"
                                type="text"
                                placeholder="Buscar clínicas..."
                                :icon="Search"
                            />
                        </div>
            </div>
                </div>

                <div
                    v-if="!visibleClinics.length"
                    class="rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
                >
                    Nenhuma clínica com agenda disponível para gerenciamento.
                </div>

                <div
                    v-else
                    class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <OpenClinicCard
                    v-for="clinic in visibleClinics"
                        :key="clinic.clinic_id"
                        :clinic="clinic"
                    />
                </div>
                <div
                    v-if="totalPages > 0"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2"
                >
                    <p class="text-sm text-gray-600">
                        {{ fromTo }}
                    </p>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="page <= 1"
                            @click="goToPage(page - 1)"
                            class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                        >
                            Anterior
                        </button>

                        <template
                            v-for="p in totalPages"
                            :key="p"
                        >
                            <button
                                v-if="
                                    p === 1 ||
                                    p === totalPages ||
                                    (p >= page - 2 && p <= page + 2)
                                "
                                type="button"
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
                                v-else-if="
                                    p === page - 3 ||
                                    p === page + 3
                                "
                                class="px-1"
                            >
                                …
                            </span>
                        </template>

                        <button
                            type="button"
                            :disabled="page >= totalPages"
                            @click="goToPage(page + 1)"
                            class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                        >
                            Próxima
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
