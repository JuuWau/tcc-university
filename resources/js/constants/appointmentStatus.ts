export const APPOINTMENT_STATUS_VALUES = [
    'scheduled',
    'confirmed',
    'waiting',
    'completed',
    'canceled',
    'no_show',
    'rescheduled',
] as const;

export type AppointmentStatus = (typeof APPOINTMENT_STATUS_VALUES)[number];

export interface AppointmentStatusStyle {
    label: string;
    classes: string;
    dotClass: string;
    iconClass: string;
    color: string;
}

export const APPOINTMENT_STATUS: Record<string, AppointmentStatusStyle> = {
    scheduled: {
        label: 'Agendado',
        classes: 'bg-sky-200 text-sky-900',
        dotClass: 'bg-sky-200',
        iconClass: 'text-sky-600',
        color: '#bae6fd',
    },
    confirmed: {
        label: 'Confirmado',
        classes: 'bg-lime-300 text-lime-900',
        dotClass: 'bg-lime-300',
        iconClass: 'text-lime-600',
        color: '#bef264',
    },
    waiting: {
        label: 'Aguardando',
        classes: 'bg-orange-200 text-orange-900',
        dotClass: 'bg-orange-200',
        iconClass: 'text-orange-600',
        color: '#fed7aa',
    },
    completed: {
        label: 'Concluído',
        classes: 'bg-teal-300 text-teal-900',
        dotClass: 'bg-teal-300',
        iconClass: 'text-teal-600',
        color: '#5eead4',
    },
    canceled: {
        label: 'Cancelado',
        classes: 'bg-slate-300 text-slate-900',
        dotClass: 'bg-slate-300',
        iconClass: 'text-slate-600',
        color: '#cbd5e1',
    },
    no_show: {
        label: 'Não compareceu',
        classes: 'bg-red-300 text-red-900',
        dotClass: 'bg-red-300',
        iconClass: 'text-red-600',
        color: '#fca5a5',
    },
    rescheduled: {
        label: 'Remarcado',
        classes: 'bg-amber-300 text-amber-900',
        dotClass: 'bg-amber-300',
        iconClass: 'text-amber-600',
        color: '#fcd34d',
    },
};

export const APPOINTMENT_STATUS_OPTIONS = APPOINTMENT_STATUS_VALUES.map(
    (value) => ({ value, label: APPOINTMENT_STATUS[value].label }),
);

export const APPOINTMENT_STATUS_LEGEND = APPOINTMENT_STATUS_VALUES.map(
    (value) => ({
        label: APPOINTMENT_STATUS[value].label,
        color: APPOINTMENT_STATUS[value].dotClass,
    }),
);

export function appointmentStatusStyle(status: string | null | undefined,): AppointmentStatusStyle 
{
    return (
        APPOINTMENT_STATUS[status ?? ''] ?? {
            label: status ?? '-',
            classes: 'bg-gray-100 text-gray-800',
            dotClass: 'bg-gray-100',
            iconClass: 'text-gray-500',
            color: '#e5e7eb',
        }
    );
}
