import { useI18n } from 'vue-i18n';
import { formatDateBr, formatDateTimeBr } from '@/src/utils/formatters';

const actionColors: Record<string, string> = {
    create: 'bg-green-100 text-green-600',
    update: 'bg-blue-100 text-blue-600',
    delete: 'bg-red-100 text-red-600',
};

const dateFields = [
    'date',
    'birth_date',
    'enrolled_at',
    'created_at',
    'updated_at',
    'deleted_at',
];

const dateTimeFields = [
    'start_at',
    'end_at',
    'scheduled_start_at',
    'scheduled_end_at',
    'evaluated_at',
    'completed_at',
    'reviewed_at',
    'expires_at',
];

const translatedValueFields = ['status', 'biological_sex', 'patient_type'];

const sensitiveFields = new Set([
    'addressable_type',
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
]);

function fieldName(field: string): string {
    const segments = field.split('.');

    return segments[segments.length - 1] ?? field;
}

export function useUserActionLogTranslations() {
    const { t, te, tm } = useI18n();

    const getActionLabel = (action: string) => {
        const key = `userActionLogs.actions.${action}`;

        return te(key) ? t(key) : action;
    };

    const getFieldLabel = (field: string) => {
        const labels = tm('userActionLogs.fields') as Record<string, unknown>;
        const exact = labels?.[field];

        if (typeof exact === 'string') {
            return exact;
        }

        const name = fieldName(field);
        const fallback = labels?.[name];

        if (typeof fallback === 'string') {
            return fallback;
        }

        return field;
    };

    const getActionColor = (action: string) =>
        actionColors[action] ?? 'bg-gray-100 text-gray-600';

    const formatFieldValue = (
        field: string,
        value: unknown,
    ): string => {
        if (value == null) {
            return '-';
        }

        if (Array.isArray(value)) {
            return value
                .map((item) => formatFieldValue(field, item))
                .join(', ');
        }

        if (typeof value === 'boolean') {
            return value ? t('common.yes') : t('common.no');
        }

        const name = fieldName(field);

        if (typeof value === 'string') {
            if (translatedValueFields.includes(name)) {
                const key = `userActionLogs.${name}.${value}`;

                return te(key) ? t(key) : value;
            }

            if (dateFields.includes(name)) {
                return formatDateBr(value);
            }

            if (dateTimeFields.includes(name)) {
                return formatDateTimeBr(value);
            }
        }

        return String(value);
    };

    function shouldShowField(field: string) {
        const name = fieldName(field);

        if (name === 'id' || name.endsWith('_id')) {
            return false;
        }

        return !sensitiveFields.has(name);
    }

    function visibleChanges(changes: Record<string, { old: unknown; new: unknown }>,) 
    {
        return Object.entries(changes).filter(([field]) =>
            shouldShowField(field),
        );
    }

    return {
        getActionLabel,
        getActionColor,
        getFieldLabel,
        formatFieldValue,
        shouldShowField,
        visibleChanges
    };
}
