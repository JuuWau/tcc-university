<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexClinicalEvaluationRequest;
use App\Http\Requests\StoreClinicalEvaluationRequest;
use App\Http\Requests\UpdateClinicalEvaluationRequest;
use App\Http\Resources\ClinicalEvaluationResource;
use App\Http\Resources\ProcedureListResource;
use App\Models\ClinicalEvaluation;
use App\Models\Patient;
use App\Services\ClinicalEvaluationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalEvaluationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected ClinicalEvaluationService $clinicalEvaluationService
    ) {}

    public function index(IndexClinicalEvaluationRequest $request, Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);
        $evaluations = $this->clinicalEvaluationService->list($patient, $page, $perPage);
        $latest = $this->clinicalEvaluationService->latest($patient);

        return response()->json([
            'evaluations' => ClinicalEvaluationResource::collection($evaluations)->resolve(),
            'meta' => [
                'current_page' => $evaluations->currentPage(),
                'last_page' => $evaluations->lastPage(),
                'per_page' => $evaluations->perPage(),
                'total' => $evaluations->total(),
                'from' => $evaluations->firstItem(),
                'to' => $evaluations->lastItem(),
            ],
            'latest' => $latest ? [
                'id' => $latest->id,
                'date' => $latest->evaluated_at?->format('d/m/Y'),
                'complaint' => $latest->complaint,
                'history' => $latest->history,
                'medications' => $latest->medications,
                'allergies' => $latest->allergies,
                'notes' => $latest->notes,
            ] : null,
            'procedures' => ProcedureListResource::collection(
                $this->clinicalEvaluationService->procedures($patient)
            )->resolve(),
        ]);
    }

    public function store(StoreClinicalEvaluationRequest $request, Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        $evaluation = $this->clinicalEvaluationService->create(
            $patient,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Avaliação criada com sucesso',
            'evaluation' => ClinicalEvaluationResource::make($evaluation)->resolve(),
        ]);
    }

    public function update(UpdateClinicalEvaluationRequest $request, Patient $patient, ClinicalEvaluation $evaluation): JsonResponse
    {
        $this->authorize('view', $patient);
        abort_unless($evaluation->patient_id === $patient->id, 404);

        $completing = $request->boolean('complete');

        $evaluation = $this->clinicalEvaluationService->update(
            $evaluation,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => $completing
                ? 'Avaliação concluída com sucesso'
                : 'Avaliação atualizada com sucesso',
            'evaluation' => ClinicalEvaluationResource::make($evaluation)->resolve(),
        ]);
    }

    public function destroy(Request $request, Patient $patient, ClinicalEvaluation $evaluation): JsonResponse
    {
        $this->authorize('view', $patient);
        abort_unless($evaluation->patient_id === $patient->id, 404);

        $this->clinicalEvaluationService->delete($evaluation, $request->user());

        return response()->json([
            'message' => 'Avaliação removida com sucesso',
        ]);
    }
}
