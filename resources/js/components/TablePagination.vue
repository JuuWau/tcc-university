<script setup lang="ts">
import type { PaginationMeta } from '@/types/pagination';
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    pagination: PaginationMeta;
    loading: boolean;
}>();

const emit = defineEmits<{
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
    <nav
        v-if="pagination.total > 0"
        :aria-label="label"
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
                @click="emit('change-page', pagination.current_page - 1)"
            >
                Anterior
            </button>

            <template v-for="(number, index) in pageNumbers" :key="number">
                <span
                    v-if="index > 0 && number - pageNumbers[index - 1] > 1"
                    class="px-1"
                    >…</span
                >
                <button
                    type="button"
                    :aria-current="
                        number === pagination.current_page ? 'page' : undefined
                    "
                    :disabled="loading || number === pagination.current_page"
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
                    loading || pagination.current_page >= pagination.last_page
                "
                @click="emit('change-page', pagination.current_page + 1)"
            >
                Próxima
            </button>
        </div>
    </nav>
</template>
