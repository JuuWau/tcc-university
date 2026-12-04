<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePeriodRequest;
use App\Http\Requests\UpdatePeriodRequest;
use App\Http\Requests\TablePeriodRequest;
use App\Data\Periods\PeriodTableFiltersData;
use App\Http\Resources\PeriodResource;
use App\Http\Resources\PeriodTableResource;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\PeriodService;
use Inertia\Inertia;

class PeriodsController extends Controller
{
    protected $periodService;

    public function __construct(PeriodService $periodService)
    {
        $this->periodService = $periodService;
    }

    /**
     * Lista períodos de uma universidade
     */
    public function index()
    {
        return Inertia::render('periods/PeriodsIndex');
    }

    public function table(TablePeriodRequest $request)
    {
        $periods = $this->periodService->paginate(
            PeriodTableFiltersData::fromRequest($request)
        );

        return PeriodTableResource::collection($periods);
    }

    public function update(UpdatePeriodRequest $request, Period $period): JsonResponse 
    {
        abort_if(
            $period->university_id !== request()->user()->university_id,
            403
        );

        try {
            $period = $this->periodService->update(
                $period,
                $request->validated()
            );

            return response()->json([
                'message' => 'Período atualizado com sucesso',
                'period' => $period,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function store(StorePeriodRequest $request): JsonResponse
    {
        try {
            $period = $this->periodService->create(
                $request->validated(),
                $request->user()->university_id
            );

            return response()->json([
                'message' => 'Período criado com sucesso',
                'period' => $period,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(Period $period): JsonResponse
    {
        abort_if(
            $period->university_id !== request()->user()->university_id,
            403
        );

        try {
            $this->periodService->delete($period);

            return response()->json([
                'message' => 'Período removido com sucesso',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function options(Request $request)
    {
        $filters = $request->validate([
            'calendar_year' => ['sometimes', 'integer', 'digits:4'],
        ]);

        $periods = $this->periodService->all(
            $request->user()->university_id,
            isset($filters['calendar_year']) ? (int) $filters['calendar_year'] : null,
        );

        return PeriodResource::collection($periods);
    }
}
