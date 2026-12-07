<script setup lang="ts">
import { AttendanceKey } from '@/keys/attendance/attendanceKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AttendanceDate } from '@/types/attendance/attendance';
import { provide, ref } from 'vue';
import AttendanceStudentsTable from './AttendanceStudentsTable.vue';

const props = defineProps<{
    clinic: {
        clinic_id: number;
        clinic_name: string;
    };
    periods: {
        id: number;
        label: string;
    }[];
    initialPeriodId?: number | null;
    initialSlotId?: number | null;
    reopeningReasons: Record<string, string>;
}>();

const loading = ref(false);

const attendance = {
    clinic: ref(props.clinic),
    periods: ref(props.periods),

    selectedPeriodId: ref<number | null>(props.initialPeriodId ?? null),
    selectedDate: ref<number | null>(null),
    initialSlotId: ref<number | null>(props.initialSlotId ?? null),

    dates: ref<AttendanceDate[]>([]),
};

provide(AttendanceKey, attendance);
provide(LoadingKey, loading);
</script>

<template>
    <AppLayout>
        <div class="space-y-6 p-6">
            <div class="w-full">
                <div class="overflow-hidden rounded-lg bg-white shadow-lg">
                    <div class="p-6 text-gray-900">
                        <AttendanceStudentsTable
                            :reopening-reasons="reopeningReasons"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
