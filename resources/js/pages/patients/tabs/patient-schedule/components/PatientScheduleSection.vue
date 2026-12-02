<script setup lang="ts">
import type { AppointmentPagination } from '@/composables/useAppointmentPages';
import { ChevronDown } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    title: string;
    description?: string;
    pagination: AppointmentPagination;
    loading: boolean;
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    'change-page': [page: number];
}>();

const pageNumbers = computed(() => {
    const { current_page, last_page } = props.pagination;

    if (last_page === 1) return [1];

    const nearby = Array.from(
        { length: 5 },
        (_, index) => current_page + index - 2,
    ).filter((page) => page > 1 && page < last_page);

    return [1, ...nearby, last_page];
});
</script>

<template>
    <section
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white"
    >
        <button
            type="button"
            class="flex w-full items-center justify-between px-6 py-4 text-left transition hover:bg-gray-50"
            @click="emit('update:open', !open)"
        >
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-gray-800">
                        {{ title }}
                    </h3>

                    <span
                        class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500"
                    >
                        {{ pagination.total }}
                    </span>
                </div>

                <p v-if="description" class="mt-1 text-sm text-gray-500">
                    {{ description }}
                </p>
            </div>

            <ChevronDown
                class="h-5 w-5 text-gray-400 transition-transform"
                :class="{ 'rotate-180': open }"
            />
        </button>

        <div v-if="open" class="border-t border-gray-100 p-6">
            <slot />

            <nav
                v-if="pagination.total > 0"
                :aria-label="title"
                class="mt-4 flex flex-wrap items-center justify-between gap-2"
            >
                <p class="text-sm text-gray-600" aria-live="polite">
                    {{ pagination.from ?? 0 }}-{{ pagination.to ?? 0 }} de
                    {{ pagination.total }}
                </p>

                <div class="flex flex-wrap items-center gap-1">
                    <button
                        type="button"
                        class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                        :disabled="loading || pagination.current_page <= 1"
                        @click="
                            emit('change-page', pagination.current_page - 1)
                        "
                    >
                        Anterior
                    </button>

                    <template
                        v-for="(number, index) in pageNumbers"
                        :key="number"
                    >
                        <span
                            v-if="
                                index > 0 && number - pageNumbers[index - 1] > 1
                            "
                            class="px-1"
                            >…</span
                        >
                        <button
                            type="button"
                            :aria-current="
                                number === pagination.current_page
                                    ? 'page'
                                    : undefined
                            "
                            :disabled="
                                loading || number === pagination.current_page
                            "
                            :class="[
                                'rounded-md px-3 py-1.5 text-sm transition',
                                number === pagination.current_page
                                    ? 'bg-sky-600 text-white shadow'
                                    : 'text-gray-600 hover:bg-gray-100',
                            ]"
                            @click="emit('change-page', number)"
                        >
                            {{ number }}
                        </button>
                    </template>

                    <button
                        type="button"
                        class="rounded border border-gray-300 bg-white px-3 py-1 text-sm hover:bg-gray-50 disabled:opacity-50"
                        :disabled="
                            loading ||
                            pagination.current_page >= pagination.last_page
                        "
                        @click="
                            emit('change-page', pagination.current_page + 1)
                        "
                    >
                        Próxima
                    </button>
                </div>
            </nav>
        </div>
    </section>
</template>
