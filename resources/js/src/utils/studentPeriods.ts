import type { Period } from '@/types/period';

export function findCurrentStudentPeriod(
    periods?: Period[],
): Period | undefined {
    return periods?.find(
        (period) => period.pivot?.is_current && period.pivot.ended_at == null,
    );
}
