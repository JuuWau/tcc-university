import { PATIENT_STATUS } from '@/types/patient/patient';

export interface PatientStatusStyle {
    label: string;
    classes: string;
}

export const PATIENT_STATUS_STYLE: Record<string, PatientStatusStyle> = {
    ativo: { label: PATIENT_STATUS.ativo, classes: 'bg-green-200 text-green-900' },
    inativo: { label: PATIENT_STATUS.inativo, classes: 'bg-slate-300 text-slate-900' },
    tratamento: { label: PATIENT_STATUS.tratamento, classes: 'bg-sky-200 text-sky-900' },
    pausa_tratamento: { label: PATIENT_STATUS.pausa_tratamento, classes: 'bg-amber-200 text-amber-900' },
    abandono: { label: PATIENT_STATUS.abandono, classes: 'bg-red-200 text-red-900' },
    concluido: { label: PATIENT_STATUS.concluido, classes: 'bg-teal-300 text-teal-900' },
    transferencia: { label: PATIENT_STATUS.transferencia, classes: 'bg-purple-200 text-purple-900' },
};

export function patientStatusStyle(
    status: string | null | undefined,
): PatientStatusStyle {
    return (
        PATIENT_STATUS_STYLE[status ?? ''] ?? {
            label: status ?? '-',
            classes: 'bg-gray-100 text-gray-800',
        }
    );
}
