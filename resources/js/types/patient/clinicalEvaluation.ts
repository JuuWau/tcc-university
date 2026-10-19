export type ClinicalEvaluationStatus = 'draft' | 'completed';

export interface ClinicalEvaluationProcedure {
    id: number;
    name: string;
    specialty: string | null;
}

export interface ClinicalEvaluationItem {
    id: number;
    tooth: string | null;
    note: string | null;
    procedure: ClinicalEvaluationProcedure;
}

export interface ClinicalEvaluationLatest {
    id: number;
    date: string;
    complaint: string | null;
    history: string | null;
    medications: string | null;
    allergies: string | null;
    notes: string | null;
}

export interface ClinicalEvaluation {
    id: number;
    status: ClinicalEvaluationStatus;
    date: string;
    time: string;
    author: string | null;
    can_manage: boolean;
    complaint: string | null;
    history: string | null;
    medications: string | null;
    allergies: string | null;
    notes: string | null;
    items: ClinicalEvaluationItem[];
}

export interface ClinicalEvaluationPayload {
    complaint: string | null;
    history: string | null;
    medications: string | null;
    allergies: string | null;
    notes: string | null;
    items: {
        procedure_id: number;
        tooth: string | null;
        note: string | null;
    }[];
    complete?: boolean;
}
