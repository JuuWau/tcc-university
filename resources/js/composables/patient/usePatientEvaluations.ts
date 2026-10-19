import type { ClinicalEvaluation, ClinicalEvaluationLatest, ClinicalEvaluationPayload, ClinicalEvaluationProcedure } from '@/types/patient/clinicalEvaluation';
import axios from 'axios';
import { ref } from 'vue';

interface ProcedureResponse {
    id: number;
    name: string;
    specialty?: {
        id: number;
        name: string;
    } | null;
}

export function apiErrorMessage(error: unknown, fallback: string): string {
    if (!axios.isAxiosError(error)) {
        return fallback;
    }

    const data = error.response?.data as
        | {
              message?: string;
              errors?: Record<string, string[]>;
          }
        | undefined;

    const firstError = data?.errors
        ? Object.values(data.errors).flat()[0]
        : undefined;

    return firstError || data?.message || fallback;
}

export function usePatientEvaluations(patientId: number) {
    const evaluations = ref<ClinicalEvaluation[]>([]);
    const procedures = ref<ClinicalEvaluationProcedure[]>([]);
    const latest = ref<ClinicalEvaluationLatest | null>(null);
    const loading = ref(false);
    const page = ref(1);
    const perPage = ref(15);
    const total = ref(0);
    const totalPages = ref(0);

    async function load(nextPage = page.value) {
        loading.value = true;

        try {
            const response = await axios.get<{
                evaluations: ClinicalEvaluation[];
                procedures: ProcedureResponse[];
                latest: ClinicalEvaluationLatest | null;
                meta: {
                    current_page: number;
                    last_page: number;
                    per_page: number;
                    total: number;
                };
            }>(`/patients/${patientId}/evaluations`, {
                params: {
                    page: nextPage,
                    per_page: perPage.value,
                },
            });

            evaluations.value = response.data.evaluations ?? [];
            latest.value = response.data.latest ?? null;
            page.value = response.data.meta.current_page;
            perPage.value = response.data.meta.per_page;
            total.value = response.data.meta.total;
            totalPages.value = response.data.meta.last_page;
            procedures.value = (response.data.procedures ?? []).map((procedure) => ({
                id: procedure.id,
                name: procedure.name,
                specialty: procedure.specialty?.name ?? null,
            }));
        } catch (error) {
            evaluations.value = [];
            latest.value = null;
            total.value = 0;
            totalPages.value = 0;
            procedures.value = [];

            throw error;
        } finally {
            loading.value = false;
        }
    }

    async function create(payload: ClinicalEvaluationPayload) {
        const response = await axios.post<{ evaluation: ClinicalEvaluation }>(
            `/patients/${patientId}/evaluations`,
            payload,
        );

        await load(1);

        return response.data.evaluation;
    }

    async function update(evaluationId: number, payload: ClinicalEvaluationPayload) {
        const response = await axios.put<{ evaluation: ClinicalEvaluation }>(
            `/patients/${patientId}/evaluations/${evaluationId}`,
            payload,
        );

        evaluations.value = evaluations.value.map((evaluation) =>
            evaluation.id === evaluationId ? response.data.evaluation : evaluation,
        );

        if (latest.value?.id === evaluationId) {
            latest.value = {
                id: response.data.evaluation.id,
                date: response.data.evaluation.date,
                complaint: response.data.evaluation.complaint,
                history: response.data.evaluation.history,
                medications: response.data.evaluation.medications,
                allergies: response.data.evaluation.allergies,
                notes: response.data.evaluation.notes,
            };
        }

        return response.data.evaluation;
    }

    async function remove(evaluationId: number) {
        await axios.delete(`/patients/${patientId}/evaluations/${evaluationId}`);

        const nextPage =
            evaluations.value.length === 1 && page.value > 1
                ? page.value - 1
                : page.value;

        await load(nextPage);
    }

    return {
        evaluations,
        procedures,
        latest,
        loading,
        page,
        perPage,
        total,
        totalPages,
        load,
        create,
        update,
        remove,
    };
}
