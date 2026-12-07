import type {
    AttendanceClinic,
    AttendanceDate,
} from '@/types/attendance/attendance';
import type { InjectionKey, Ref } from 'vue';

export interface AttendanceContext {
    clinic: Ref<AttendanceClinic>;
    periods: Ref<{ id: number; label: string }[]>;
    selectedPeriodId: Ref<number | null>;
    selectedDate: Ref<number | null>;
    dates: Ref<AttendanceDate[]>;
    initialSlotId: Ref<number | null>;
}

export const AttendanceKey = Symbol(
    'AttendanceKey',
) as InjectionKey<AttendanceContext>;
