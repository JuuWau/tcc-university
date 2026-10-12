<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfessorDashboardRequest;
use App\Http\Resources\ProfessorDashboardResource;
use App\Services\ProfessorDashboardService;

class ProfessorDashboardController extends Controller
{
    public function __construct(
        protected ProfessorDashboardService $dashboardService,
    ) {}

    public function professor(ProfessorDashboardRequest $request)
    {
        $dashboard = $this->dashboardService->professor($request->user());

        return new ProfessorDashboardResource($dashboard);
    }
}
