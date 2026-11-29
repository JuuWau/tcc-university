const DATE_ONLY = /^(\d{4})-(\d{2})-(\d{2})$/;
const BR_DATE = /^(\d{2})\/(\d{2})\/(\d{4})$/;
const TIME_ONLY = /^\d{2}:\d{2}(?::\d{2})?$/;
const UTC_MIDNIGHT =
    /^(\d{4})-(\d{2})-(\d{2})T00:00:00(?:\.0+)?(?:Z|[+-]00:00)$/;
const LOCAL_MIDNIGHT =
    /^(\d{4})-(\d{2})-(\d{2})[ T]00:00:00(?:\.0+)?$/;

export function parseAppDate(value: string | Date | null | undefined): Date | null {
    if (!value) {
        return null;
    }

    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? null : value;
    }

    const trimmed = value.trim();

    if (!trimmed) {
        return null;
    }

    const brDate = BR_DATE.exec(trimmed);

    if (brDate) {
        return new Date(
            Number(brDate[3]),
            Number(brDate[2]) - 1,
            Number(brDate[1]),
        );
    }

    const dateOnly = DATE_ONLY.exec(trimmed);

    if (dateOnly) {
        return new Date(
            Number(dateOnly[1]),
            Number(dateOnly[2]) - 1,
            Number(dateOnly[3]),
        );
    }

    const utcMidnight = UTC_MIDNIGHT.exec(trimmed);

    if (utcMidnight) {
        return new Date(
            Number(utcMidnight[1]),
            Number(utcMidnight[2]) - 1,
            Number(utcMidnight[3]),
        );
    }

    const localMidnight = LOCAL_MIDNIGHT.exec(trimmed);

    if (localMidnight) {
        return new Date(
            Number(localMidnight[1]),
            Number(localMidnight[2]) - 1,
            Number(localMidnight[3]),
        );
    }

    const parsed = new Date(trimmed);

    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

export function formatDateBr(date: string | Date | null | undefined): string {
    const parsed = parseAppDate(date);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleDateString('pt-BR');
}

export function formatTime(value: string | Date | null | undefined): string {
    if (!value) {
        return '';
    }

    if (typeof value === 'string' && TIME_ONLY.test(value.trim())) {
        return value.trim().slice(0, 5);
    }

    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleTimeString('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function formatTimeRange(
    start: string | Date | null | undefined,
    end: string | Date | null | undefined,
): string {
    return `${formatTime(start)} às ${formatTime(end)}`;
}

export function formatChairLimit(limit: number | null | undefined): string {
    return limit && limit > 0 ? String(limit) : 'Sem limites de cadeiras';
}

export function formatDateTimeShortBr(
    value: string | Date | null | undefined,
): string {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleString('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

export function formatLongDateBr(
    value: string | Date | null | undefined = new Date(),
): string {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

export function formatWeekdayDayMonthBr(
    value: string | Date | null | undefined,
): string {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: '2-digit',
    });
}

export function formatMonthYearBr(
    value: string | Date | null | undefined,
): string {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleDateString('pt-BR', {
        month: 'long',
        year: 'numeric',
    });
}

export function formatDateTimeBr(date: string | Date | null | undefined): string {
    if (!date) {
        return '';
    }

    if (typeof date === 'string' && DATE_ONLY.test(date.trim())) {
        return formatDateBr(date);
    }

    const parsed = parseAppDate(date);

    if (!parsed) {
        return '';
    }

    return parsed.toLocaleString('pt-BR');
}

export function formatDateTime(date: Date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const seconds = String(date.getSeconds()).padStart(2, '0');

    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
}

export function toDateInputValue(
    value: string | Date | null | undefined,
): string {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return '';
    }

    const year = parsed.getFullYear();
    const month = String(parsed.getMonth() + 1).padStart(2, '0');
    const day = String(parsed.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function daysSince(value: string | Date | null | undefined): number | null {
    const parsed = parseAppDate(value);

    if (!parsed) {
        return null;
    }

    const start = Date.UTC(
        parsed.getFullYear(),
        parsed.getMonth(),
        parsed.getDate(),
    );
    const now = new Date();
    const end = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

    return Math.round((end - start) / 86_400_000);
}

export function getTodayDateKey(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function isPastDate(date: string): boolean {
    return date < getTodayDateKey();
}

export interface PeriodLabelSource {
    academic_year: number | string;
    semester: number | string;
    calendar_year: number | string;
}

export function formatPeriodLabel(
    period: PeriodLabelSource | null | undefined,
): string {
    if (!period) {
        return '';
    }

    return `${period.academic_year}º ano ${period.semester}º semestre de ${period.calendar_year}`;
}
