<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeactivateClinicRequest;
use App\Http\Requests\StoreClinicRequest;
use App\Http\Requests\UpdateClinicRequest;
use App\Http\Requests\TableClinicRequest;
use App\Data\Clinics\ClinicTableFiltersData;
use App\Http\Resources\ClinicResource;
use App\Http\Resources\ClinicTableResource;
use App\Models\Clinic;
use App\Models\User;
use App\Services\ClinicService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;

class ClinicController extends Controller
{
    public function __construct(
        protected ClinicService $clinicService
    ) {}

    public function index()
    {
        return Inertia::render('clinics/ClinicsIndex', [
            'clinics' => [],
        ]);
    }

    public function table(TableClinicRequest $request)
    {
        $clinics = $this->clinicService->paginate(
            ClinicTableFiltersData::fromRequest($request)
        );

        return ClinicTableResource::collection($clinics);
    }

    public function store(StoreClinicRequest $request): JsonResponse
    {
        try {
            $clinic = $this->clinicService->create($request->validated());

            return response()->json([
                'message' => 'Clínica criada com sucesso',
                'clinic' => $clinic,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(UpdateClinicRequest $request, Clinic $clinic): JsonResponse
    {
        try {
            $clinic = $this->clinicService->update(
                $clinic,
                $request->validated()
            );

            return response()->json([
                'message' => 'Clínica atualizada com sucesso',
                'clinic' => $clinic,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function deactivate(DeactivateClinicRequest $request, Clinic $clinic): JsonResponse
    {
        try {
            $this->clinicService->deactivate($clinic);

            return response()->json([
                'message' => 'Clínica inativada com sucesso',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function activate(Clinic $clinic): JsonResponse
    {
        try {
            $this->clinicService->activate($clinic);

            return response()->json([
                'message' => 'Clínica ativada com sucesso',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(Clinic $clinic): JsonResponse
    {
        try {
            $this->clinicService->destroy($clinic);

            return response()->json([
                'message' => 'Clínica removida com sucesso',
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function getClinics()
    {
        $clinics = $this->clinicService->getClinics();

        return ClinicResource::collection($clinics);
    }
}
