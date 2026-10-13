<script setup lang="ts">
import { useUserActionLogTranslations } from '@/composables/user/useUserActionLogTranslations';
import type { ActivityLogChange } from '@/types/user/userActionLog';
import { computed } from 'vue';

const props = defineProps<{
    changes: Record<string, ActivityLogChange> | null;
}>();

const { getFieldLabel, formatFieldValue, visibleChanges } =
    useUserActionLogTranslations();

const rows = computed(() =>
    props.changes ? visibleChanges(props.changes) : [],
);
</script>

<template>
    <p v-if="rows.length === 0" class="text-sm text-gray-500">
        {{ $t('userActionLogs.noDetails') }}
    </p>

    <template v-else>
        <div class="space-y-3 md:hidden">
            <div
                v-for="[field, change] in rows"
                :key="field"
                class="rounded-lg border border-gray-200 bg-white p-3"
            >
                <p class="text-sm font-medium text-gray-900">
                    {{ getFieldLabel(String(field)) }}
                </p>

                <p class="mt-2 text-xs font-medium text-gray-400">
                    {{ $t('userActionLogs.headers.before') }}
                </p>
                <p class="mt-1 text-sm break-words text-gray-700">
                    {{ formatFieldValue(String(field), change.old) }}
                </p>

                <p class="mt-2 text-xs font-medium text-gray-400">
                    {{ $t('userActionLogs.headers.after') }}
                </p>
                <p class="mt-1 text-sm break-words text-gray-700">
                    {{ formatFieldValue(String(field), change.new) }}
                </p>
            </div>
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[32rem] text-sm">
                <thead>
                    <tr class="border-b text-left text-gray-500">
                        <th class="pr-3 pb-2">
                            {{ $t('userActionLogs.headers.field') }}
                        </th>
                        <th class="pr-3 pb-2">
                            {{ $t('userActionLogs.headers.before') }}
                        </th>
                        <th class="pb-2">
                            {{ $t('userActionLogs.headers.after') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="[field, change] in rows"
                        :key="field"
                        class="border-b last:border-b-0"
                    >
                        <td class="py-2 pr-3 font-medium break-words">
                            {{ getFieldLabel(String(field)) }}
                        </td>
                        <td class="py-2 pr-3 break-words">
                            {{ formatFieldValue(String(field), change.old) }}
                        </td>
                        <td class="py-2 break-words">
                            {{ formatFieldValue(String(field), change.new) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
</template>
